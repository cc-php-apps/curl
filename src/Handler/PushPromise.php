<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Handler;

/**
 * Обещание HTTP/2 server push: разобранные заголовки push-запроса.
 *
 * cURL передаёт заголовки PUSH_PROMISE строками «имя:значение», где
 * псевдозаголовки начинаются с двоеточия (`:scheme:https`). Обещание без
 * `:scheme`, `:authority` или `:path` не описывает ресурс и отклоняется.
 *
 * @internal
 */
final class PushPromise
{
    /**
     * @param string $origin источник ресурса (`схема://authority`)
     * @param string $path путь ресурса с query
     * @param array<string, string> $headers заголовки push-запроса, включая псевдозаголовки
     */
    private function __construct(
        public readonly string $origin,
        public readonly string $path,
        public readonly array $headers,
    ) {
    }

    /**
     * Разобрать заголовки PUSH_PROMISE.
     *
     * @param array<array-key, non-empty-string> $lines строки «имя:значение» от cURL
     *
     * @return self|null обещание или `null`, если не хватает псевдозаголовков
     */
    public static function parse(array $lines): ?self
    {
        $headers = [];

        foreach ($lines as $line) {
            $colon = strpos($line, ':', 1);

            if ($colon !== false) {
                $headers[substr($line, 0, $colon)] = substr($line, $colon + 1);
            }
        }

        if (!isset($headers[':scheme'], $headers[':authority'], $headers[':path'])) {
            return null;
        }

        return new self($headers[':scheme'] . '://' . $headers[':authority'], $headers[':path'], $headers);
    }

    /**
     * Полный URL проталкиваемого ресурса.
     *
     * @return string URL
     */
    public function url(): string
    {
        return $this->origin . $this->path;
    }
}
