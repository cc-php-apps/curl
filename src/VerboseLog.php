<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\RequestException;
use CloudCastle\Curl\Security\Redactor;
use Psr\Log\LoggerInterface;

/**
 * Отладочный журнал cURL (`CURLOPT_VERBOSE`) с маскированием секретов.
 *
 * cURL пишет журнал во временный файл, а обработчик и пул после каждого
 * завершённого обмена вызывают {@see self::flush()}: новый текст проходит через
 * {@see Redactor::redactLog()} и уходит в приёмник — поток, функцию или
 * журнал PSR-3 (уровень debug, сообщение `curl.verbose`, текст в `output`).
 * Значения `Authorization`, `Cookie` и других чувствительных заголовков
 * редактора, учётные данные в URL и строки-секреты в приёмник не попадают.
 * Подключается через {@see Tuning} (параметр `verbose`).
 *
 * @api
 */
final class VerboseLog
{
    /** Сообщение о невозможности создать временный файл журнала. */
    private const NO_BUFFER = 'Не удалось создать временный файл отладочного журнала cURL.';

    /** Путь к временному файлу журнала. */
    private readonly string $path;

    /**
     * Поток временного файла, в который пишет cURL (открыт на дозапись).
     *
     * @var resource
     */
    private readonly mixed $buffer;

    /**
     * Приёмник замаскированного журнала.
     *
     * @var \Closure(string): void
     */
    private readonly \Closure $sink;

    /** Сколько байт файла уже передано приёмнику. */
    private int $offset = 0;

    /**
     * @param mixed $target приёмник: открытый поток (resource), функция `function (string $text): void`
     *     или журнал PSR-3
     * @param Redactor $redactor редактор секретов (дополнительные заголовки и строки-секреты)
     *
     * @throws RequestException если приёмник не поддерживается или временный файл не создаётся
     */
    public function __construct(mixed $target, private readonly Redactor $redactor = new Redactor())
    {
        $this->sink = $this->sink($target);
        $path = tempnam(sys_get_temp_dir(), 'curl-verbose-');
        $this->path = \is_string($path) ? $path : throw new RequestException(self::NO_BUFFER);
        $buffer = fopen($this->path, 'ab');
        $this->buffer = \is_resource($buffer) ? $buffer : throw new RequestException(self::NO_BUFFER);
    }

    /**
     * Закрыть и удалить временный файл.
     */
    public function __destruct()
    {
        fclose($this->buffer);
        unlink($this->path);
    }

    /**
     * Поток, в который cURL пишет журнал (`CURLOPT_STDERR`).
     *
     * @return resource временный файл, открытый на дозапись
     */
    public function stream(): mixed
    {
        return $this->buffer;
    }

    /**
     * Передать накопленные строки журнала в приёмник с маскированием.
     *
     * Передаются только завершённые строки: недописанная строка ждёт
     * следующего вызова, чтобы заголовок с секретом не разрезался пополам и
     * не прошёл мимо маскирования. Когда передано всё, файл очищается.
     * Пустой журнал приёмнику не передаётся.
     */
    public function flush(): void
    {
        fflush($this->buffer);
        $chunk = (string) file_get_contents($this->path, false, null, $this->offset);
        $end = strrpos($chunk, "\n");
        $lines = $end === false ? '' : substr($chunk, 0, $end + 1);
        $this->offset += \strlen($lines);

        if ($lines === $chunk) {
            ftruncate($this->buffer, 0);
            $this->offset = 0;
        }

        if ($lines !== '') {
            ($this->sink)($this->redactor->redactLog($lines));
        }
    }

    /**
     * Привести приёмник к функции.
     *
     * @param mixed $target поток, функция или журнал PSR-3
     *
     * @return \Closure(string): void функция, принимающая замаскированный текст
     *
     * @throws RequestException если приёмник не поддерживается
     */
    private function sink(mixed $target): \Closure
    {
        if ($target instanceof LoggerInterface) {
            return static function (string $text) use ($target): void {
                $target->debug('curl.verbose', ['output' => $text]);
            };
        }

        if (\is_resource($target)) {
            return static function (string $text) use ($target): void {
                fwrite($target, $text);
            };
        }

        if (\is_callable($target)) {
            return static function (string $text) use ($target): void {
                $target($text);
            };
        }

        throw new RequestException('Приёмник журнала cURL должен быть потоком, функцией или журналом PSR-3.');
    }
}
