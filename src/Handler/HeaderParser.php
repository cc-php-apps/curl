<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Handler;

use CloudCastle\Curl\Headers;

/**
 * Разбор строк заголовков ответа cURL в код состояния и набор заголовков.
 *
 * Учитывает промежуточные блоки (`100 Continue`, ответ прокси на `CONNECT`):
 * значимыми считаются статус и заголовки последнего блока. Имена заголовков
 * сохраняют исходное написание, значения группируются регистронезависимо.
 *
 * @internal
 */
final class HeaderParser
{
    /**
     * Разобрать строки заголовков.
     *
     * @param list<string> $lines строки заголовков в порядке поступления
     *
     * @return array{status: int, reason: string, headers: Headers} код состояния, фраза и заголовки
     */
    public static function parse(array $lines): array
    {
        $status = 0;
        $reason = '';
        $headers = new Headers();

        foreach ($lines as $line) {
            if (preg_match('#^HTTP/\d(?:\.\d)?\s+(\d{3})\s*(.*)#', $line, $match) === 1) {
                $status = (int) $match[1];
                $reason = trim($match[2]);
                $headers = new Headers();

                continue;
            }

            $separator = strpos($line, ':');

            if ($separator === false) {
                continue;
            }

            $name = trim(substr($line, 0, $separator));
            $value = substr($line, $separator + 1);

            if ($name !== '') {
                $headers = $headers->withAdded($name, $value);
            }
        }

        return ['status' => $status, 'reason' => $reason, 'headers' => $headers];
    }
}
