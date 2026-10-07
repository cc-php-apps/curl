<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Handler\CurlConfigurator;
use CloudCastle\Curl\Handler\ExchangeOutcome;
use CloudCastle\Curl\Handler\PushAcceptor;
use CloudCastle\Curl\Handler\ResponseAccumulator;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Security\SsrfGuard;
use LogicException;

/**
 * Параллельное выполнение независимых запросов на базе `curl_multi`.
 *
 * Выполняет запросы одновременно, но не более `concurrency` за раз, освобождая
 * слот сразу по завершении очередного обмена. Перед добавлением каждый запрос
 * проходит защиту от SSRF. Возвращает карту «ключ → {@see PoolResult}», где
 * результат каждого запроса независим: сбой одного не прерывает остальные.
 *
 * Пул выполняет по одному обмену на запрос (без авто-перенаправлений и повторов)
 * — это низкоуровневый примитив пропускной способности; для полного конвейера
 * применяйте {@see Client::send()}.
 *
 * Функции `curl_*` и `curl_multi_*` вызываются без указания пространства имён —
 * в тестах их можно подменить, не выходя в сеть.
 *
 * @api
 */
final class Pool
{
    /**
     * @var array<array-key, Request> запросы по ключу
     */
    private array $requests = [];

    /**
     * @var array<int, array{0: array-key, 1: ResponseAccumulator, 2: resource|null, 3: Request, 4: \CurlHandle}>
     *      активные обмены по идентификатору дескриптора
     */
    private array $entries = [];

    /**
     * @var array<array-key, PoolResult> накопленные результаты
     */
    private array $results = [];

    /**
     * @var PushAcceptor|null приём HTTP/2 server push (`null` — push отключён)
     */
    private ?PushAcceptor $push = null;

    /**
     * @var array{0: \CurlMultiHandle, 1: list<array{0: array-key, 1: Request}>, 2: int}|null
     *      неблокирующий прогон: мульти-дескриптор, очередь и её указатель (`null` — не идёт)
     */
    private ?array $ticking = null;

    private readonly ExchangeOutcome $outcome;

    /**
     * @param int $concurrency максимум одновременных запросов
     * @param CurlConfigurator $configurator сборщик опций cURL
     * @param SsrfGuard $guard защита от SSRF
     * @param Redactor|null $redactor редактор секретов для сообщений об ошибках (`null` — стандартный)
     */
    public function __construct(
        private readonly int $concurrency = 10,
        private readonly CurlConfigurator $configurator = new CurlConfigurator(),
        private readonly SsrfGuard $guard = new SsrfGuard(),
        ?Redactor $redactor = null,
    ) {
        $this->outcome = new ExchangeOutcome($redactor);
    }

    /**
     * Максимум одновременных запросов.
     *
     * @return int предел конкурентности
     */
    public function concurrency(): int
    {
        return $this->concurrency;
    }

    /**
     * Добавить запрос с явным ключом.
     *
     * @param int|string $key ключ результата
     * @param Request $request запрос
     *
     * @return $this этот же пул
     */
    public function add(int|string $key, Request $request): self
    {
        $this->requests[$key] = $request;

        return $this;
    }

    /**
     * Добавить запрос с автоматическим числовым ключом.
     *
     * @param Request $request запрос
     *
     * @return $this этот же пул
     */
    public function addRequest(Request $request): self
    {
        $this->requests[] = $request;

        return $this;
    }

    /**
     * Принимать ресурсы HTTP/2 server push.
     *
     * Сервер может заранее протолкнуть ресурсы, связанные с запросом (стили к
     * странице, связанные сущности к ответу API), сэкономив круговые задержки.
     * Принятый ресурс выдаётся отдельным результатом с ключом `push:<URL>`.
     * Push с другого источника (схема, хост, порт), чем у исходного запроса,
     * отклоняется всегда; остальные — по решению фильтра.
     *
     * @param (callable(string, array<string, string>): bool)|null $filter решение по URL и заголовкам
     *                                                                   push-запроса (`null` — принимать все)
     *
     * @return $this этот же пул
     */
    public function acceptServerPush(?callable $filter = null): self
    {
        $this->push = new PushAcceptor($filter);

        return $this;
    }

    /**
     * Выполнить все запросы и вернуть результаты.
     *
     * Очередь запросов потребляется: после вызова пул пуст и готов к новому
     * набору запросов, а прежние результаты не переносятся в следующий прогон.
     *
     * @return array<array-key, PoolResult> карта «ключ → результат»
     */
    public function send(): array
    {
        return iterator_to_array($this->stream(), true);
    }

    /**
     * Выполнять запросы и выдавать результаты по мере готовности.
     *
     * Генератор отдаёт пары «ключ → {@see PoolResult}» в порядке завершения
     * обменов, не накапливая все ответы в памяти: обработанный результат можно
     * сразу отпустить. Досрочный выход из цикла (`break`) корректно освобождает
     * незавершённые дескрипторы. Очередь запросов потребляется.
     *
     * @return \Generator<array-key, PoolResult> результаты по мере завершения
     */
    public function stream(): \Generator
    {
        if ($this->ticking !== null) {
            throw new LogicException('Пул выполняет неблокирующий прогон: дождитесь isIdle().');
        }

        $pending = $this->queue();

        if ($pending !== []) {
            yield from $this->run($pending);
        }
    }

    /**
     * Выполнить один неблокирующий шаг обмена и вернуть готовые результаты.
     *
     * Для встраивания в event loop (ReactPHP, Amp/Revolt, таймеры Swoole):
     * вызывайте периодически, пока {@see Pool::isIdle()} не вернёт `true`.
     * Шаг не ждёт сеть — передаёт данные, которые уже готовы, и сразу
     * возвращает управление циклу. Запросы, добавленные во время прогона,
     * выполняются следующим прогоном.
     *
     * @return array<array-key, PoolResult> результаты, завершившиеся на этом шаге
     *
     * @SuppressWarnings("PHPMD.UnusedLocalVariable")
     */
    public function tick(): array
    {
        $this->ticking ??= $this->startTicking();

        if ($this->ticking === null) {
            return [];
        }

        [$multi, $pending, $index] = $this->ticking;
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 0.0);

        while (($info = curl_multi_info_read($multi)) !== false) {
            $this->complete($multi, $info);
            $index = $this->fill($multi, $pending, $index);
        }

        $this->ticking = [$multi, $pending, $index];
        $results = $this->results;
        $this->results = [];

        if ($this->entries === []) {
            $this->abandon($multi);
            $this->ticking = null;
        }

        return $results;
    }

    /**
     * Нет ли ни очереди, ни незавершённого неблокирующего прогона.
     *
     * @return bool `true`, если пул простаивает
     */
    public function isIdle(): bool
    {
        return $this->ticking === null && $this->requests === [];
    }

    /**
     * Начать неблокирующий прогон очереди.
     *
     * @return array{0: \CurlMultiHandle, 1: list<array{0: array-key, 1: Request}>, 2: int}|null
     *         состояние прогона или `null`, если очередь пуста
     */
    private function startTicking(): ?array
    {
        $pending = $this->queue();

        if ($pending === []) {
            return null;
        }

        $multi = curl_multi_init();
        $this->push?->enable($multi, $this->pushed(...));

        return [$multi, $pending, $this->fill($multi, $pending, 0)];
    }

    /**
     * Забрать очередь запросов.
     *
     * @return list<array{0: array-key, 1: Request}> пары «ключ + запрос»
     */
    private function queue(): array
    {
        $pending = [];

        foreach ($this->requests as $key => $request) {
            $pending[] = [$key, $request];
        }

        $this->requests = [];

        return $pending;
    }

    /**
     * Прогнать очередь запросов через `curl_multi`.
     *
     * Цикл управляется набором активных обменов `$entries`: он опустошается ровно
     * тогда, когда прочитаны все завершающие сообщения. Обязательный по сигнатуре
     * out-параметр `curl_multi_exec` намеренно не используется — состояние обмена
     * отслеживается точнее через `$entries`.
     *
     * @param non-empty-list<array{0: array-key, 1: Request}> $pending очередь «ключ + запрос»
     *
     * @return \Generator<array-key, PoolResult> результаты по мере завершения
     *
     * @SuppressWarnings("PHPMD.UnusedLocalVariable")
     */
    private function run(array $pending): \Generator
    {
        $multi = curl_multi_init();
        $this->push?->enable($multi, $this->pushed(...));

        try {
            $index = $this->fill($multi, $pending, 0);

            do {
                yield from $this->drain();
                curl_multi_exec($multi, $running);
                curl_multi_select($multi, 0.05);

                while (($info = curl_multi_info_read($multi)) !== false) {
                    $this->complete($multi, $info);
                    $index = $this->fill($multi, $pending, $index);
                }
            } while ($this->entries !== []);

            yield from $this->drain();
        } finally {
            $this->abandon($multi);
        }
    }

    /**
     * Колбэк HTTP/2 server push: зарегистрировать принятый обмен.
     *
     * @param PushAcceptor $push приёмник push
     * @param \CurlHandle $parent дескриптор исходного запроса
     * @param \CurlHandle $pushed дескриптор проталкиваемого ресурса
     * @param array<array-key, non-empty-string> $headers заголовки PUSH_PROMISE
     *
     * @return int `CURL_PUSH_OK` или `CURL_PUSH_DENY`
     */
    private function pushed(PushAcceptor $push, \CurlHandle $parent, \CurlHandle $pushed, array $headers): int
    {
        $accepted = $push->accept($this->entries[spl_object_id($parent)][3] ?? null, $headers);

        if ($accepted === null) {
            return CURL_PUSH_DENY;
        }

        [$key, $accumulator, $request] = $accepted;
        curl_setopt_array($pushed, $this->configurator->receivers($accumulator));
        $this->entries[spl_object_id($pushed)] = [$key, $accumulator, null, $request, $pushed];

        return CURL_PUSH_OK;
    }

    /**
     * Отдать накопленные результаты и очистить буфер.
     *
     * @return \Generator<array-key, PoolResult> накопленные результаты
     */
    private function drain(): \Generator
    {
        $results = $this->results;
        $this->results = [];

        yield from $results;
    }

    /**
     * Освободить незавершённые обмены и мульти-дескриптор.
     *
     * @param \CurlMultiHandle $multi мульти-дескриптор
     */
    private function abandon(\CurlMultiHandle $multi): void
    {
        foreach ($this->entries as [, $accumulator, $upload, , $handle]) {
            curl_multi_remove_handle($multi, $handle);
            $accumulator->close();
            $this->closeUpload($upload);
        }

        $this->entries = [];
        curl_multi_close($multi);
    }

    /**
     * Заполнить свободные слоты запросами из очереди.
     *
     * @param \CurlMultiHandle $multi мульти-дескриптор
     * @param list<array{0: array-key, 1: Request}> $pending очередь запросов
     * @param int $index текущий указатель очереди
     *
     * @return int новый указатель очереди
     */
    private function fill(\CurlMultiHandle $multi, array $pending, int $index): int
    {
        $count = \count($pending);

        while ($index < $count && \count($this->entries) < $this->concurrency) {
            [$key, $request] = $pending[$index];
            ++$index;
            $this->launch($multi, $key, $request);
        }

        return $index;
    }

    /**
     * Подготовить и добавить один запрос в мульти-дескриптор.
     *
     * @param \CurlMultiHandle $multi мульти-дескриптор
     * @param array-key $key ключ результата
     * @param Request $request запрос
     */
    private function launch(\CurlMultiHandle $multi, int|string $key, Request $request): void
    {
        try {
            $this->guard($request);
        } catch (\Throwable $e) {
            $this->results[$key] = PoolResult::rejected($e);

            return;
        }

        $handle = curl_init();

        if ($handle === false) {
            $this->results[$key] = PoolResult::rejected(Exception\NetworkException::initFailed());

            return;
        }

        $accumulator = new ResponseAccumulator(
            $request->options()->maxResponseSize(),
            $request->sink(),
            $request->resumeFrom() > 0,
            $request->onHeaders(),
        );
        $upload = $this->openUpload($request);

        curl_setopt_array($handle, $this->configurator->configure($request, $accumulator, $upload));
        curl_multi_add_handle($multi, $handle);

        $this->entries[spl_object_id($handle)] = [$key, $accumulator, $upload, $request, $handle];
    }

    /**
     * Завершить обмен по сообщению `curl_multi_info_read` и собрать результат.
     *
     * @param \CurlMultiHandle $multi мульти-дескриптор
     * @param array<array-key, mixed> $info сообщение `curl_multi_info_read`
     */
    private function complete(\CurlMultiHandle $multi, array $info): void
    {
        $handle = $this->asHandle($info['handle'] ?? null);

        if (!$handle instanceof \CurlHandle) {
            return;
        }

        $handleId = spl_object_id($handle);

        if (!isset($this->entries[$handleId])) {
            return;
        }

        [$key, $accumulator, $upload, $request] = $this->entries[$handleId];
        unset($this->entries[$handleId]);

        $accumulator->close();
        $this->results[$key] = $this->outcome->resolve(
            $request,
            $accumulator,
            curl_errno($handle),
            curl_error($handle),
            curl_getinfo($handle),
        );

        curl_multi_remove_handle($multi, $handle);
        unset($handle);
        $this->closeUpload($upload);
        $request->options()->tuning()->verbose()?->flush();
    }

    /**
     * Привести значение к дескриптору cURL или `null`.
     *
     * @param mixed $value значение из сообщения `curl_multi_info_read`
     *
     * @return \CurlHandle|null дескриптор или `null`
     */
    private function asHandle(mixed $value): ?\CurlHandle
    {
        return $value instanceof \CurlHandle ? $value : null;
    }

    /**
     * Проверить запрос защитой от SSRF.
     *
     * @param Request $request запрос
     */
    private function guard(Request $request): void
    {
        $options = $request->options();

        if ($options->ssrfProtection()) {
            $this->guard->assertAllowed($request->uri(), $options->allowsPrivateNetwork());
        }
    }

    /**
     * Открыть поток выгрузки, если тело — файл.
     *
     * @param Request $request запрос
     *
     * @return resource|null поток или `null`
     */
    private function openUpload(Request $request): mixed
    {
        $path = $request->body()->uploadFile();

        if ($path === null) {
            return null;
        }

        $stream = @fopen($path, 'rb');

        return $stream === false ? null : $stream;
    }

    /**
     * Закрыть поток выгрузки.
     *
     * @param resource|null $upload поток или `null`
     */
    private function closeUpload(mixed $upload): void
    {
        if ($upload !== null) {
            fclose($upload);
        }
    }
}
