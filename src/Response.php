<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\HttpStatusException;
use CloudCastle\Curl\Exception\JsonException;
use CloudCastle\Curl\Exception\ResponseFormatException;
use CloudCastle\Parser\Json\Exception\MalformedJsonException;
use CloudCastle\Parser\Json\Json;
use CloudCastle\Parser\Neon\Neon;
use CloudCastle\Parser\Xml\Xml;
use CloudCastle\Parser\Yaml\Yaml;
use Stringable;

/**
 * Неизменяемый ответ на запрос.
 *
 * Содержит код состояния, заголовки, тело, тайминги и итоговый адрес (с учётом
 * перенаправлений). Предоставляет удобные проверки класса статуса и разбор тела
 * в структурированные форматы: JSON ({@see Response::json()}), XML
 * ({@see Response::xml()}), YAML ({@see Response::yaml()}), NEON
 * ({@see Response::neon()}) или автоматически по формату ответа
 * ({@see Response::parsed()}). Приведение к строке возвращает сырое тело. При
 * потоковой загрузке в файл тело в памяти не хранится — доступен путь назначения
 * через {@see Response::sinkPath()}.
 *
 * @api
 */
final class Response implements Stringable
{
    /**
     * @param int $status код состояния HTTP
     * @param string $reason пояснительная фраза статуса
     * @param Headers $headers заголовки ответа
     * @param string $body тело ответа (пустое при потоковой загрузке в файл)
     * @param Timing $timing тайминги выполнения
     * @param string $effectiveUrl итоговый адрес после перенаправлений
     * @param string|null $sinkPath путь файла-приёмника при потоковой загрузке
     * @param array<array-key, mixed> $info полные сведения об обмене (`curl_getinfo`)
     * @param list<string> $redirects адреса пройденных перенаправлений (по порядку)
     */
    public function __construct(
        private readonly int $status,
        private readonly string $reason,
        private readonly Headers $headers,
        private readonly string $body,
        private readonly Timing $timing = new Timing(),
        private readonly string $effectiveUrl = '',
        private readonly ?string $sinkPath = null,
        private readonly array $info = [],
        private readonly array $redirects = [],
    ) {
    }

    /**
     * Код состояния HTTP.
     *
     * @return int код состояния
     */
    public function status(): int
    {
        return $this->status;
    }

    /**
     * Пояснительная фраза статуса.
     *
     * @return string фраза (может быть пустой)
     */
    public function reason(): string
    {
        return $this->reason;
    }

    /**
     * Заголовки ответа.
     *
     * @return Headers набор заголовков
     */
    public function headers(): Headers
    {
        return $this->headers;
    }

    /**
     * Значения заголовка, объединённые запятой.
     *
     * @param string $name имя заголовка (регистр не важен)
     *
     * @return string объединённые значения (пустая строка, если заголовка нет)
     */
    public function header(string $name): string
    {
        return $this->headers->line($name);
    }

    /**
     * Тело ответа.
     *
     * @return string тело (пустое при потоковой загрузке в файл)
     */
    public function body(): string
    {
        return $this->body;
    }

    /**
     * Привести ответ к строке — возвращает сырое тело.
     *
     * @return string тело ответа
     */
    #[\Override]
    public function __toString(): string
    {
        return $this->body;
    }

    /**
     * Тайминги выполнения.
     *
     * @return Timing тайминги
     */
    public function timing(): Timing
    {
        return $this->timing;
    }

    /**
     * Итоговый адрес после перенаправлений.
     *
     * @return string адрес (может быть пустым)
     */
    public function effectiveUrl(): string
    {
        return $this->effectiveUrl;
    }

    /**
     * Путь файла-приёмника при потоковой загрузке.
     *
     * @return string|null путь или `null`, если тело в памяти
     */
    public function sinkPath(): ?string
    {
        return $this->sinkPath;
    }

    /**
     * Полные сведения об обмене (`curl_getinfo`): IP и порт сервера, размеры,
     * число соединений, версия протокола и прочее.
     *
     * @return array<array-key, mixed> сведения (пусто, если обработчик их не даёт)
     */
    public function info(): array
    {
        return $this->info;
    }

    /**
     * Цепочка сертификатов сервера (при включённом сборе в {@see Tuning}).
     *
     * @return list<array<array-key, mixed>> сертификаты от сервера к корню
     */
    public function certificates(): array
    {
        return $this->arrays($this->info['certinfo'] ?? null);
    }

    /**
     * Отобрать массивы из значения-списка.
     *
     * @param mixed $value значение из сведений обмена
     *
     * @return list<array<array-key, mixed>> вложенные массивы
     */
    private function arrays(mixed $value): array
    {
        if (!\is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, static fn (mixed $item): bool => \is_array($item) && $item !== []));
    }

    /**
     * Адреса пройденных перенаправлений в порядке переходов.
     *
     * @return list<string> адреса (пусто, если перенаправлений не было)
     */
    public function redirects(): array
    {
        return $this->redirects;
    }

    /**
     * Копия ответа с историей перенаправлений.
     *
     * @param list<string> $redirects адреса пройденных перенаправлений
     *
     * @return self новый ответ
     */
    public function withRedirects(array $redirects): self
    {
        return new self(
            $this->status,
            $this->reason,
            $this->headers,
            $this->body,
            $this->timing,
            $this->effectiveUrl,
            $this->sinkPath,
            $this->info,
            $redirects,
        );
    }

    /**
     * Выбросить исключение, если ответ — ошибка клиента или сервера (4xx/5xx).
     *
     * @return $this этот же ответ, если он не ошибочный
     *
     * @throws HttpStatusException для кодов 400 и выше
     */
    public function throwIfError(): self
    {
        if ($this->status >= 400) {
            throw HttpStatusException::fromResponse($this);
        }

        return $this;
    }

    /**
     * Разобрать тело пользовательским декодером.
     *
     * @template T
     *
     * @param callable(string): T $decoder декодер тела
     *
     * @return T результат декодера
     */
    public function decodeWith(callable $decoder): mixed
    {
        return $decoder($this->body);
    }

    /**
     * Разобрать тело ответа как JSON.
     *
     * @param bool $associative возвращать ли объекты как ассоциативные массивы
     *
     * @return mixed декодированное значение
     *
     * @throws JsonException если тело не является корректным JSON
     */
    public function json(bool $associative = true): mixed
    {
        try {
            return $associative ? Json::decode($this->body) : Json::decodeObject($this->body);
        } catch (MalformedJsonException $e) {
            throw JsonException::decodeFailed($e->getMessage());
        }
    }

    /**
     * Разобрать тело ответа как XML.
     *
     * @return array<string, mixed> дерево элементов (текст, атрибуты, потомки)
     *
     * @throws ResponseFormatException если тело не является корректным XML
     */
    public function xml(): array
    {
        try {
            return Xml::toArray($this->body);
        } catch (\Throwable $e) {
            throw ResponseFormatException::parseFailed('XML', $e->getMessage(), $e);
        }
    }

    /**
     * Разобрать тело ответа как YAML.
     *
     * @return mixed разобранное значение (отображение, список или скаляр)
     *
     * @throws ResponseFormatException если тело не является корректным YAML
     */
    public function yaml(): mixed
    {
        try {
            return Yaml::parse($this->body);
        } catch (\Throwable $e) {
            throw ResponseFormatException::parseFailed('YAML', $e->getMessage(), $e);
        }
    }

    /**
     * Разобрать тело ответа как NEON.
     *
     * @return mixed разобранное значение (отображение, список или скаляр)
     *
     * @throws ResponseFormatException если тело не является корректным NEON
     */
    public function neon(): mixed
    {
        try {
            return Neon::decode($this->body);
        } catch (\Throwable $e) {
            throw ResponseFormatException::parseFailed('NEON', $e->getMessage(), $e);
        }
    }

    /**
     * Разобрать тело автоматически по формату ответа.
     *
     * Формат определяется по заголовку `Content-Type` и по содержимому тела. Для
     * JSON, XML, YAML и NEON возвращается разобранное значение; для прочих типов —
     * сырое тело как строка. Если заголовок и содержимое указывают на разные
     * форматы, разбор считается неоднозначным.
     *
     * @return mixed разобранное значение или сырое тело, если формат не распознан
     *
     * @throws ResponseFormatException при неоднозначном формате или ошибке разбора
     */
    public function parsed(): mixed
    {
        return match (BodyFormat::detect($this->header('Content-Type'), $this->body)) {
            BodyFormat::Json => $this->json(),
            BodyFormat::Xml => $this->xml(),
            BodyFormat::Yaml => $this->yaml(),
            BodyFormat::Neon => $this->neon(),
            null => $this->body,
        };
    }

    /**
     * Успешен ли ответ (класс 2xx).
     *
     * @return bool `true`, если код в диапазоне 200–299
     */
    public function isSuccessful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    /**
     * Является ли ответ перенаправлением (класс 3xx).
     *
     * @return bool `true`, если код в диапазоне 300–399
     */
    public function isRedirect(): bool
    {
        return $this->status >= 300 && $this->status < 400;
    }

    /**
     * Является ли ответ ошибкой клиента (класс 4xx).
     *
     * @return bool `true`, если код в диапазоне 400–499
     */
    public function isClientError(): bool
    {
        return $this->status >= 400 && $this->status < 500;
    }

    /**
     * Является ли ответ ошибкой сервера (класс 5xx).
     *
     * @return bool `true`, если код >= 500
     */
    public function isServerError(): bool
    {
        return $this->status >= 500;
    }

    /**
     * Сохранить тело ответа в файл.
     *
     * @param string $path путь назначения
     *
     * @return int число записанных байт
     *
     * @throws \CloudCastle\Curl\Exception\CurlException если запись не удалась
     */
    public function saveTo(string $path): int
    {
        $written = @file_put_contents($path, $this->body);

        if ($written === false) {
            throw new Exception\CurlException(sprintf('Не удалось сохранить ответ в файл "%s".', $path));
        }

        return $written;
    }
}
