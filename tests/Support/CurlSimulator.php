<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Support;

/**
 * Детерминированный симулятор обмена cURL для тестов.
 *
 * Подменённые функции `curl_*` и `curl_multi_*` (см. `native_overrides.php`)
 * делегируют сюда. Симулятор создаёт настоящие дескрипторы, но обмен не
 * выполняет: при `curl_exec`/`curl_multi_exec` он проигрывает заранее заданный
 * сценарий ответа через колбэки приёма данных (`CURLOPT_HEADERFUNCTION`,
 * `CURLOPT_WRITEFUNCTION`, `CURLOPT_PROGRESSFUNCTION`), после чего `curl_errno`,
 * `curl_error` и `curl_getinfo` возвращают заданные значения. Запросы в сеть не
 * уходят, а поведение полностью воспроизводимо.
 *
 * @internal
 */
final class CurlSimulator
{
    private static bool $active = false;

    private static bool $initFails = false;

    private static bool $shareSetoptFails = false;

    /**
     * @var list<string>|false|null подменённый ответ `gethostbynamel` (null — реальный DNS)
     */
    private static array|false|null $dns = null;

    /**
     * @var list<int> записанные значения `curl_share_setopt` (какие данные шарятся)
     */
    private static array $shareData = [];

    private static int $openResources = 0;

    private static int $closedResources = 0;

    private static int $multiRemoved = 0;

    private static int $activeHandles = 0;

    private static int $peakActiveHandles = 0;

    private static int $selectCalls = 0;

    private static int $execCalls = 0;

    private static int $initCalls = 0;

    private static int $resetCalls = 0;

    /**
     * @var list<int> записанные аргументы `usleep` в микросекундах
     */
    private static array $sleeps = [];

    /**
     * @var list<array{msg: int, result: int, handle: \CurlHandle}> проигранные, но ещё не опубликованные сообщения
     */
    private static array $multiCompleted = [];

    /**
     * @var list<array{headerLines: list<string>, body: string, info: array<string, mixed>, errno: int, error: string}>
     *      очередь сценариев ответа
     */
    private static array $queue = [];

    /**
     * Опции по дескриптору. Ключ — сам объект дескриптора: {@see \WeakMap}
     * освобождает запись автоматически, как только PHP уничтожает дескриптор
     * (например, при `unset()` в коде библиотеки) — так симулятор точно повторяет
     * управление памятью рантайма.
     *
     * @var \WeakMap<\CurlHandle, array<int, mixed>>
     */
    private static \WeakMap $optionsByHandle;

    /**
     * @var array<int, mixed> опции последнего перехваченного дескриптора (сохраняются после закрытия)
     */
    private static array $lastOptions = [];

    /**
     * @var list<array<int, mixed>> опции всех перехваченных дескрипторов по порядку
     */
    private static array $optionsHistory = [];

    /**
     * @var bool записывать ли опции всех дескрипторов
     */
    private static bool $recordHistory = false;

    /**
     * @var bool обрабатывать мульти-обмены в обратном порядке добавления
     */
    private static bool $reverseMulti = false;

    /**
     * @var int размер фрагмента, которыми передаётся тело (`0` — целиком)
     */
    private static int $chunkSize = 0;

    /**
     * Результат по дескриптору (ключ — объект дескриптора, см. {@see \WeakMap}).
     *
     * @var \WeakMap<\CurlHandle, array{errno: int, error: string, info: array<string, mixed>}>
     */
    private static \WeakMap $resultByHandle;

    /**
     * @var list<\CurlHandle> дескрипторы, добавленные в мульти-обмен и ещё не обработанные
     */
    private static array $multiPending = [];

    /**
     * @var list<array{msg: int, result: int, handle: \CurlHandle}> очередь сообщений мульти-обмена
     */
    private static array $multiMessages = [];

    /**
     * @var array<int, int|callable> опции мульти-дескриптора (из `curl_multi_setopt`)
     */
    private static array $multiOptions = [];

    /**
     * @var list<array<array-key, mixed>> заголовки PUSH_PROMISE, которые сервер «протолкнёт» при следующем обмене
     */
    private static array $pushes = [];

    /**
     * @var list<int> решения колбэка push (`CURL_PUSH_OK`/`CURL_PUSH_DENY`)
     */
    private static array $pushDecisions = [];

    /** @var list<float> тайм-ауты вызовов `curl_multi_select` */
    private static array $selectTimeouts = [];

    private static int $multiClosed = 0;

    /**
     * Сбросить всё состояние симулятора (вызывается в setUp/tearDown).
     */
    public static function reset(): void
    {
        self::$active = false;
        self::$initFails = false;
        self::$shareSetoptFails = false;
        self::$dns = null;
        self::$shareData = [];
        self::$openResources = 0;
        self::$closedResources = 0;
        self::$multiRemoved = 0;
        self::$activeHandles = 0;
        self::$peakActiveHandles = 0;
        self::$selectCalls = 0;
        self::$execCalls = 0;
        self::$initCalls = 0;
        self::$resetCalls = 0;
        self::$sleeps = [];
        self::$multiCompleted = [];
        self::$queue = [];
        /** @var \WeakMap<\CurlHandle, array<int, mixed>> $options */
        $options = new \WeakMap();
        self::$optionsByHandle = $options;
        self::$lastOptions = [];
        self::$optionsHistory = [];
        self::$recordHistory = false;
        self::$reverseMulti = false;
        self::$chunkSize = 0;
        /** @var \WeakMap<\CurlHandle, array{errno: int, error: string, info: array<string, mixed>}> $results */
        $results = new \WeakMap();
        self::$resultByHandle = $results;
        self::$multiPending = [];
        self::$multiMessages = [];
        self::$multiOptions = [];
        self::$pushes = [];
        self::$pushDecisions = [];
        self::$selectTimeouts = [];
        self::$multiClosed = 0;
    }

    /**
     * Запомнить опцию мульти-дескриптора (из подменённого `curl_multi_setopt`).
     *
     * @param int $option опция `CURLMOPT_*`
     * @param int|callable $value значение
     */
    public static function multiOption(int $option, int|callable $value): void
    {
        self::$multiOptions[$option] = $value;
    }

    /**
     * Заданные опции мульти-дескриптора.
     *
     * @return array<int, int|callable> опции `CURLMOPT_*`
     */
    public static function multiOptions(): array
    {
        return self::$multiOptions;
    }

    /**
     * Протолкнуть ресурс при следующем мульти-обмене (от имени первого ожидающего запроса).
     *
     * Принятый push получает следующий сценарий из очереди ответов после исходного запроса.
     *
     * @param array<array-key, mixed> $headers заголовки PUSH_PROMISE «имя:значение» (как их отдаёт libcurl)
     */
    public static function queuePush(array $headers): void
    {
        self::$pushes[] = $headers;
    }

    /**
     * Решения колбэка push в порядке вызова.
     *
     * @return list<int> `CURL_PUSH_OK`/`CURL_PUSH_DENY`
     */
    public static function pushDecisions(): array
    {
        return self::$pushDecisions;
    }

    /**
     * Вызвать колбэк push для запланированных обещаний; принятые — добавить в обмен.
     */
    private static function deliverPushes(): void
    {
        $callback = self::asCallable(self::$multiOptions[CURLMOPT_PUSHFUNCTION] ?? null);
        $parent = self::$multiPending[0] ?? null;

        if ($callback === null || $parent === null) {
            return;
        }

        foreach (self::$pushes as $headers) {
            $pushed = \curl_init();

            if ($pushed === false) {
                throw new \RuntimeException('Не удалось создать дескриптор push.');
            }

            $decision = self::toInt($callback($parent, $pushed, $headers));
            self::$pushDecisions[] = $decision;

            if ($decision === CURL_PUSH_OK) {
                self::multiAdd($pushed);
            }
        }

        self::$pushes = [];
    }

    /**
     * Включить симуляцию обмена cURL (иначе подмены вызывают настоящий cURL).
     */
    public static function activate(): void
    {
        self::$active = true;
    }

    /**
     * Активна ли симуляция.
     *
     * @return bool `true`, если подмены должны проигрывать сценарии
     */
    public static function isActive(): bool
    {
        return self::$active;
    }

    /**
     * Задать ответ `gethostbynamel` (для проверки защиты от SSRF без сети).
     *
     * @param list<string>|false $addresses IP-адреса или false при сбое
     */
    public static function setDns(array|false $addresses): void
    {
        self::$dns = $addresses;
    }

    /**
     * Подменённый ответ `gethostbynamel` или `null` для реального DNS.
     *
     * @return list<string>|false|null адреса, false или null
     */
    public static function dns(): array|false|null
    {
        return self::$dns;
    }

    /**
     * Форсировать сбой `curl_init()`.
     */
    public static function failInit(): void
    {
        self::$initFails = true;
    }

    /**
     * Должен ли `curl_init()` вернуть false.
     *
     * @return bool `true`, если инициализация обязана провалиться
     */
    public static function initFails(): bool
    {
        return self::$initFails;
    }

    /**
     * Записать вызов `curl_init()` (для проверки переиспользования дескриптора).
     */
    public static function recordInit(): void
    {
        ++self::$initCalls;
    }

    /**
     * Число вызовов `curl_init()`.
     *
     * @return int количество созданных дескрипторов
     */
    public static function initCalls(): int
    {
        return self::$initCalls;
    }

    /**
     * Форсировать сбой `curl_share_setopt()`.
     */
    public static function failShareSetopt(): void
    {
        self::$shareSetoptFails = true;
    }

    /**
     * Должен ли `curl_share_setopt()` вернуть false.
     *
     * @return bool `true`, если настройка общего пула обязана провалиться
     */
    public static function shareSetoptFails(): bool
    {
        return self::$shareSetoptFails;
    }

    /**
     * Записать значение `curl_share_setopt` (вид разделяемых данных).
     *
     * @param int $data значение `CURL_LOCK_DATA_*`
     */
    public static function recordShareData(int $data): void
    {
        self::$shareData[] = $data;
    }

    /**
     * Записанные виды разделяемых данных в порядке настройки.
     *
     * @return list<int> значения `CURL_LOCK_DATA_*`
     */
    public static function shareData(): array
    {
        return self::$shareData;
    }

    /**
     * Поставить в очередь успешный ответ.
     *
     * @param int $status код состояния HTTP
     * @param array<string, string> $headers заголовки ответа
     * @param string $body тело ответа
     * @param array<string, mixed> $info дополнительные сведения `curl_getinfo`
     */
    public static function queueResponse(int $status, array $headers = [], string $body = '', array $info = []): void
    {
        $lines = ['HTTP/1.1 ' . $status . ' ' . self::reason($status) . "\r\n"];

        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value . "\r\n";
        }

        $lines[] = "\r\n";
        $mergedInfo = array_merge(['http_code' => $status, 'url' => 'https://example.com/'], $info);

        self::$queue[] = ['headerLines' => $lines, 'body' => $body, 'info' => $mergedInfo, 'errno' => 0, 'error' => ''];
    }

    /**
     * Поставить в очередь ответ с готовыми строками заголовков.
     *
     * @param list<string> $headerLines строки заголовков (с CRLF)
     * @param string $body тело ответа
     * @param array<string, mixed> $info сведения `curl_getinfo`
     */
    public static function queueRaw(array $headerLines, string $body = '', array $info = []): void
    {
        self::$queue[] = ['headerLines' => $headerLines, 'body' => $body, 'info' => $info, 'errno' => 0, 'error' => ''];
    }

    /**
     * Поставить в очередь сетевую ошибку обмена.
     *
     * @param int $errno код ошибки cURL
     * @param string $error текст ошибки cURL
     */
    public static function queueError(int $errno, string $error = 'ошибка'): void
    {
        self::$queue[] = ['headerLines' => [], 'body' => '', 'info' => [], 'errno' => $errno, 'error' => $error];
    }

    /**
     * Запомнить опции дескриптора (вызов из подменённого `curl_setopt_array`).
     *
     * @param \CurlHandle $handle дескриптор
     * @param array<int, mixed> $options опции cURL
     */
    public static function captureOptions(\CurlHandle $handle, array $options): void
    {
        self::$optionsByHandle[$handle] = $options;
        self::$lastOptions = $options;

        if (self::$recordHistory) {
            self::$optionsHistory[] = $options;
        }
    }

    /**
     * Завершать мульти-обмены в порядке, обратном добавлению (сценарии берутся по очереди).
     */
    public static function completeInReverse(): void
    {
        self::$reverseMulti = true;
    }

    /**
     * Начать запись опций всех дескрипторов (см. {@see optionsHistory()}).
     */
    public static function recordHistory(): void
    {
        self::$recordHistory = true;
    }

    /**
     * Опции всех перехваченных дескрипторов в порядке настройки.
     *
     * @return list<array<int, mixed>> опции cURL
     */
    public static function optionsHistory(): array
    {
        return self::$optionsHistory;
    }

    /**
     * Передавать тело в колбэк записи фрагментами указанного размера.
     *
     * @param positive-int $size размер фрагмента, байт
     */
    public static function splitBody(int $size): void
    {
        self::$chunkSize = $size;
    }

    /**
     * Опции последнего перехваченного дескриптора (доступны и после закрытия).
     *
     * @return array<int, mixed> опции cURL
     */
    public static function lastOptions(): array
    {
        return self::$lastOptions;
    }

    /**
     * Сбросить состояние переиспользуемого дескриптора (вызов из `curl_reset`).
     *
     * Повторяет поведение настоящего `curl_reset`: очищает ранее заданные опции и
     * результат обмена для дескриптора; следующий `curl_setopt_array`/`curl_exec`
     * наполнит их заново.
     *
     * @param \CurlHandle $handle дескриптор
     */
    public static function resetHandle(\CurlHandle $handle): void
    {
        ++self::$resetCalls;
        unset(self::$optionsByHandle[$handle], self::$resultByHandle[$handle]);
    }

    /**
     * Число вызовов `curl_reset()` (переиспользований дескриптора).
     *
     * @return int количество сбросов дескриптора
     */
    public static function resetCalls(): int
    {
        return self::$resetCalls;
    }

    /**
     * Выполнить сценарий для дескриптора (вызов из подменённого `curl_exec`).
     *
     * @param \CurlHandle $handle дескриптор
     *
     * @return bool успех обмена
     */
    public static function exec(\CurlHandle $handle): bool
    {
        $script = self::nextScript();
        self::play($handle, $script);

        return self::resultFor($handle)['errno'] === 0;
    }

    /**
     * Код ошибки последнего обмена дескриптора.
     *
     * @param \CurlHandle $handle дескриптор
     *
     * @return int код ошибки cURL
     */
    public static function errno(\CurlHandle $handle): int
    {
        return self::resultFor($handle)['errno'];
    }

    /**
     * Результат обмена дескриптора или значения по умолчанию.
     *
     * @param \CurlHandle $handle дескриптор
     *
     * @return array{errno: int, error: string, info: array<string, mixed>} результат
     */
    private static function resultFor(\CurlHandle $handle): array
    {
        $result = self::$resultByHandle[$handle] ?? null;

        return $result ?? ['errno' => 0, 'error' => '', 'info' => []];
    }

    /**
     * Текст ошибки последнего обмена дескриптора.
     *
     * @param \CurlHandle $handle дескриптор
     *
     * @return string текст ошибки cURL
     */
    public static function error(\CurlHandle $handle): string
    {
        return self::resultFor($handle)['error'];
    }

    /**
     * Сведения последнего обмена дескриптора.
     *
     * @param \CurlHandle $handle дескриптор
     *
     * @return array<string, mixed> сведения `curl_getinfo`
     */
    public static function info(\CurlHandle $handle): array
    {
        return self::resultFor($handle)['info'];
    }

    /**
     * Зарегистрировать дескриптор в мульти-обмене (из `curl_multi_add_handle`).
     *
     * @param \CurlHandle $handle дескриптор
     */
    public static function multiAdd(\CurlHandle $handle): void
    {
        self::$multiPending[] = $handle;
        ++self::$activeHandles;
        self::$peakActiveHandles = max(self::$peakActiveHandles, self::$activeHandles);
    }

    /**
     * Обработать добавленные дескрипторы (из `curl_multi_exec`).
     *
     * В режиме {@see CurlSimulator::simulateBlocking()} первый вызов сообщает о
     * незавершённых передачах, не обрабатывая их, — это позволяет проверить путь
     * ожидания через `curl_multi_select`.
     *
     * @return int число всё ещё выполняющихся передач
     */
    public static function multiExec(): int
    {
        if (++self::$execCalls > 1000) {
            throw new \RuntimeException(
                'Страж симулятора: слишком много вызовов curl_multi_exec ' .
                '(вероятно, снят curl_multi_select).',
            );
        }

        self::deliverPushes();
        $pending = self::$reverseMulti ? array_reverse(self::$multiPending) : self::$multiPending;

        foreach ($pending as $handle) {
            $script = self::nextScript();
            self::play($handle, $script);
            self::$multiCompleted[] = ['msg' => 1, 'result' => self::resultFor($handle)['errno'], 'handle' => $handle];
        }

        self::$multiPending = [];

        return \count(self::$multiCompleted);
    }

    /**
     * Опубликовать завершённые обмены как сообщения (из `curl_multi_select`).
     *
     * Сообщения становятся доступны `curl_multi_info_read` только после ожидания —
     * так снятие `curl_multi_select` или `curl_multi_exec` приводит к зависанию и
     * ловится тайм-аутом мутационного теста.
     */
    public static function multiSelect(float $timeout = 1.0): void
    {
        self::$selectTimeouts[] = $timeout;

        if (++self::$selectCalls > 1000) {
            throw new \RuntimeException(
                'Страж симулятора: слишком много итераций мульти-цикла ' .
                '(вероятно, зависание из-за мутации).',
            );
        }

        foreach (self::$multiCompleted as $message) {
            self::$multiMessages[] = $message;
        }

        self::$multiCompleted = [];
    }

    /**
     * Поставить сообщение мульти-обмена (для проверки защитных веток `complete`).
     *
     * @param mixed $handle значение поля `handle`
     * @param int $result код результата
     */
    public static function seedMessage(mixed $handle, int $result = 0): void
    {
        /** @var array{msg: int, result: int, handle: \CurlHandle} $message */
        $message = ['msg' => 1, 'result' => $result, 'handle' => $handle];
        self::$multiCompleted[] = $message;
    }

    /**
     * Тайм-ауты всех вызовов `curl_multi_select`.
     *
     * @return list<float> тайм-ауты в секундах
     */
    public static function selectTimeouts(): array
    {
        return self::$selectTimeouts;
    }

    /**
     * Записать закрытие мульти-дескриптора (из `curl_multi_close`).
     */
    public static function recordMultiClose(): void
    {
        ++self::$multiClosed;
    }

    /**
     * Число закрытий мульти-дескрипторов.
     *
     * @return int количество вызовов `curl_multi_close`
     */
    public static function multiClosed(): int
    {
        return self::$multiClosed;
    }

    /**
     * Прочитать следующее сообщение мульти-обмена (из `curl_multi_info_read`).
     *
     * @return array{msg: int, result: int, handle: \CurlHandle}|false сообщение или false
     */
    public static function multiInfoRead(): array|false
    {
        return array_shift(self::$multiMessages) ?? false;
    }

    /**
     * Записать снятие дескриптора из мульти-обмена (из `curl_multi_remove_handle`).
     */
    public static function recordMultiRemove(): void
    {
        ++self::$multiRemoved;
        --self::$activeHandles;
    }

    /**
     * Число снятий дескрипторов из мульти-обмена.
     *
     * @return int количество вызовов `curl_multi_remove_handle`
     */
    public static function multiRemoved(): int
    {
        return self::$multiRemoved;
    }

    /**
     * Пиковое число одновременно активных дескрипторов в мульти-обмене.
     *
     * @return int максимум одновременных обменов
     */
    public static function peakActiveHandles(): int
    {
        return self::$peakActiveHandles;
    }

    /**
     * Записать вызов `usleep` (из подменённой функции сна).
     *
     * @param int $microseconds аргумент `usleep`
     */
    public static function recordSleep(int $microseconds): void
    {
        self::$sleeps[] = $microseconds;
    }

    /**
     * Записанные вызовы `usleep` в микросекундах.
     *
     * @return list<int> длительности сна
     */
    public static function sleeps(): array
    {
        return self::$sleeps;
    }

    /**
     * Записать открытие потока (из подменённого `fopen`).
     */
    public static function recordOpen(): void
    {
        ++self::$openResources;
    }

    /**
     * Записать закрытие потока (из подменённого `fclose`).
     */
    public static function recordClose(): void
    {
        ++self::$closedResources;
    }

    /**
     * Все ли открытые потоки закрыты (баланс fopen/fclose).
     *
     * @return bool `true`, если число открытий равно числу закрытий
     */
    public static function resourcesBalanced(): bool
    {
        return self::$openResources === self::$closedResources;
    }

    /**
     * Число открытых потоков.
     *
     * @return int количество вызовов `fopen`
     */
    public static function openResources(): int
    {
        return self::$openResources;
    }

    /**
     * Взять следующий сценарий из очереди (или пустой ответ 200).
     *
     * @return array{
     *     headerLines: list<string>,
     *     body: string,
     *     info: array<string, mixed>,
     *     errno: int,
     *     error: string
     * } сценарий
     */
    private static function nextScript(): array
    {
        $script = array_shift(self::$queue);

        if ($script === null) {
            return [
                'headerLines' => ["HTTP/1.1 200 OK\r\n", "\r\n"],
                'body' => '',
                'info' => ['http_code' => 200, 'url' => 'https://example.com/'],
                'errno' => 0,
                'error' => '',
            ];
        }

        return $script;
    }

    /**
     * Проиграть сценарий: вызвать колбэки приёма и запомнить результат.
     *
     * @param \CurlHandle $handle дескриптор
     * @param array{
     *     headerLines: list<string>,
     *     body: string,
     *     info: array<string, mixed>,
     *     errno: int,
     *     error: string
     * } $script сценарий
     */
    private static function play(\CurlHandle $handle, array $script): void
    {
        $options = self::$optionsByHandle[$handle] ?? null;
        $options ??= [];
        $errno = $script['errno'];
        $error = $script['error'];

        if ($errno === 0 && !self::feed($handle, $options, $script)) {
            $errno = CURLE_WRITE_ERROR;
            $error = 'Failure writing output to destination';
        }

        self::$resultByHandle[$handle] = [
            'errno' => $errno,
            'error' => $error,
            'info' => $script['info'],
        ];
    }

    /**
     * Передать заголовки и тело в колбэки приёма.
     *
     * @param \CurlHandle $handle дескриптор
     * @param array<int, mixed> $options опции cURL
     * @param array{
     *     headerLines: list<string>,
     *     body: string,
     *     info: array<string, mixed>,
     *     errno: int,
     *     error: string
     * } $script сценарий
     *
     * @return bool `false`, если колбэк прервал передачу (вернул не длину данных)
     */
    private static function feed(\CurlHandle $handle, array $options, array $script): bool
    {
        $header = self::asCallable($options[CURLOPT_HEADERFUNCTION] ?? null);

        if ($header !== null) {
            foreach ($script['headerLines'] as $line) {
                if ($header($handle, $line) !== strlen($line)) {
                    return false;
                }
            }
        }

        $progress = self::asCallable($options[CURLOPT_PROGRESSFUNCTION] ?? null);

        if ($progress !== null && $progress($handle, strlen($script['body']), strlen($script['body']), 0, 0) !== 0) {
            return false;
        }

        $file = self::asStream($options[CURLOPT_FILE] ?? null);

        if ($file !== null) {
            fwrite($file, $script['body']);

            return true;
        }

        $write = self::asCallable($options[CURLOPT_WRITEFUNCTION] ?? null);

        if ($write === null || $script['body'] === '') {
            return true;
        }

        $chunks = self::$chunkSize > 0 ? str_split($script['body'], self::$chunkSize) : [$script['body']];

        foreach ($chunks as $chunk) {
            if ($write($handle, $chunk) !== strlen($chunk)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Привести произвольное значение к целому (для by-ref из настоящего cURL).
     *
     * @param mixed $value значение
     *
     * @return int целое значение или `0`
     */
    public static function toInt(mixed $value): int
    {
        return is_int($value) ? $value : 0;
    }

    /**
     * Привести значение к открытому потоку или `null`.
     *
     * @param mixed $value значение опции cURL
     *
     * @return resource|null поток или `null`
     */
    private static function asStream(mixed $value): mixed
    {
        return \is_resource($value) ? $value : null;
    }

    /**
     * Привести значение к вызываемому или `null`.
     *
     * @param mixed $value значение опции cURL
     *
     * @return callable|null колбэк или `null`
     */
    private static function asCallable(mixed $value): ?callable
    {
        return is_callable($value) ? $value : null;
    }

    /**
     * Стандартная поясняющая фраза статуса для тестовых ответов.
     *
     * @param int $status код состояния
     *
     * @return string фраза статуса
     */
    private static function reason(int $status): string
    {
        return match ($status) {
            200 => 'OK',
            301 => 'Moved Permanently',
            302 => 'Found',
            303 => 'See Other',
            307 => 'Temporary Redirect',
            404 => 'Not Found',
            429 => 'Too Many Requests',
            500 => 'Internal Server Error',
            503 => 'Service Unavailable',
            default => 'Status',
        };
    }
}
