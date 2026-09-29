<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Преобразование интернационализированных доменных имён (IDN) в ASCII.
 *
 * Кодирует каждую метку хоста с не-ASCII символами алгоритмом Punycode
 * (RFC 3492) с префиксом `xn--` (RFC 5891) после приведения к нижнему регистру.
 * ASCII-хосты возвращаются без изменений. Не требует расширения `intl`.
 *
 * @api
 */
final class Idn
{
    private const BASE = 36;

    private const T_MIN = 1;

    private const T_MAX = 26;

    private const SKEW = 38;

    private const DAMP = 700;

    private const INITIAL_BIAS = 72;

    private const DIGITS = 'abcdefghijklmnopqrstuvwxyz0123456789';

    /**
     * Преобразовать хост в ASCII-совместимую форму.
     *
     * @param string $host хост в UTF-8 (например, `пример.рф`)
     *
     * @return string ASCII-хост (например, `xn--e1afmkfd.xn--p1ai`)
     */
    public static function toAscii(string $host): string
    {
        if (preg_match('/[\x80-\xFF]/', $host) !== 1) {
            return $host;
        }

        $labels = explode('.', mb_strtolower($host, 'UTF-8'));

        return implode('.', array_map(self::label(...), $labels));
    }

    /**
     * Закодировать одну метку хоста.
     *
     * @param string $label метка в нижнем регистре
     *
     * @return string ASCII-метка
     */
    private static function label(string $label): string
    {
        $chars = mb_str_split($label, 1, 'UTF-8');
        $codePoints = array_map(static fn (string $char): int => intval(mb_ord($char, 'UTF-8')), $chars);
        $basic = '';

        foreach ($chars as $char) {
            if (\strlen($char) === 1) {
                $basic .= $char;
            }
        }

        if (\strlen($basic) === \count($codePoints)) {
            return $label;
        }

        return 'xn--' . ($basic === '' ? '' : $basic . '-') . self::encode($codePoints, \strlen($basic));
    }

    /**
     * Закодировать не-ASCII часть метки (основной цикл RFC 3492, раздел 6.3).
     *
     * @param list<int> $codePoints кодовые точки метки
     * @param int $basicCount число базовых (ASCII) кодовых точек
     *
     * @return string закодированная часть
     */
    private static function encode(array $codePoints, int $basicCount): string
    {
        $output = '';
        $next = 0x80;
        $delta = 0;
        $bias = self::INITIAL_BIAS;
        $handled = $basicCount;
        $total = \count($codePoints);

        while ($handled < $total) {
            $pending = array_filter($codePoints, static fn (int $point): bool => $point >= $next);
            $minimum = min([...$pending, PHP_INT_MAX]);
            $delta += ($minimum - $next) * ($handled + 1);
            $next = $minimum;

            foreach ($codePoints as $codePoint) {
                if ($codePoint < $next) {
                    ++$delta;
                }

                if ($codePoint === $next) {
                    $output .= self::variableInteger($delta, $bias);
                    $bias = self::adapt($delta, $handled + 1, $handled === $basicCount);
                    $delta = 0;
                    ++$handled;
                }
            }

            ++$delta;
            ++$next;
        }

        return $output;
    }

    /**
     * Представить дельту обобщённым целым переменной длины.
     *
     * @param int $delta дельта
     * @param int $bias текущее смещение
     *
     * @return string цифры Punycode
     */
    private static function variableInteger(int $delta, int $bias): string
    {
        $output = '';
        $quotient = $delta;

        for ($offset = self::BASE;; $offset += self::BASE) {
            $threshold = max(self::T_MIN, min(self::T_MAX, $offset - $bias));

            if ($quotient < $threshold) {
                return $output . self::digit($quotient);
            }

            $output .= self::digit($threshold + ($quotient - $threshold) % (self::BASE - $threshold));
            $quotient = intdiv($quotient - $threshold, self::BASE - $threshold);
        }
    }

    /**
     * Адаптация смещения (RFC 3492, раздел 6.1).
     *
     * @param int $delta дельта
     * @param int $points число обработанных кодовых точек
     * @param bool $first первая ли это адаптация
     *
     * @return int новое смещение
     */
    private static function adapt(int $delta, int $points, bool $first): int
    {
        $delta = intdiv($delta, $first ? self::DAMP : 2);
        $delta += intdiv($delta, $points);
        $offset = 0;

        while ($delta > 455) {
            $delta = intdiv($delta, self::BASE - self::T_MIN);
            $offset += self::BASE;
        }

        return $offset + intdiv(36 * $delta, $delta + self::SKEW);
    }

    /**
     * Цифра Punycode для значения 0–35 (`a`–`z`, `0`–`9`).
     *
     * @param int $value значение цифры
     *
     * @return string символ цифры
     */
    private static function digit(int $value): string
    {
        return self::DIGITS[$value];
    }
}
