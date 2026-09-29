<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Раскрытие шаблонов URI по RFC 6570 (все четыре уровня).
 *
 * Поддерживает простую подстановку `{var}`, зарезервированную `{+var}` и
 * фрагментную `{#var}`, метки `{.var}`, сегменты пути `{/var}`, параметры пути
 * `{;var}`, строку запроса `{?var}` и её продолжение `{&var}`, а также
 * модификаторы префикса `{var:3}` и раскрытия `{var*}` для списков и
 * ассоциативных массивов. Неопределённые переменные (`null`, пустой массив)
 * пропускаются, как требует стандарт.
 *
 * @api
 */
final class UriTemplate
{
    /**
     * Правила операторов: префикс, разделитель, именованность, подстановка для
     * пустого значения и разрешение зарезервированных символов.
     *
     * @var array<string, array{0: string, 1: string, 2: bool, 3: string, 4: bool}>
     */
    private const OPERATORS = [
        '' => ['', ',', false, '', false],
        '+' => ['', ',', false, '', true],
        '#' => ['#', ',', false, '', true],
        '.' => ['.', '.', false, '', false],
        '/' => ['/', '/', false, '', false],
        ';' => [';', ';', true, '', false],
        '?' => ['?', '&', true, '=', false],
        '&' => ['&', '&', true, '=', false],
    ];

    /**
     * Раскрыть шаблон, подставив переменные.
     *
     * @param string $template шаблон URI (например, `/users/{id}{?fields*}`)
     * @param array<string, scalar|array<array-key, scalar>|null> $variables значения переменных
     *
     * @return string раскрытый URI
     */
    public static function expand(string $template, array $variables): string
    {
        return (string) preg_replace_callback(
            '/\{([^{}]+)\}/',
            static fn (array $match): string => self::expression($match[1], $variables),
            $template,
        );
    }

    /**
     * Раскрыть одно выражение в фигурных скобках.
     *
     * @param string $expression содержимое скобок
     * @param array<string, scalar|array<array-key, scalar>|null> $variables значения переменных
     *
     * @return string результат подстановки
     */
    private static function expression(string $expression, array $variables): string
    {
        $operator = isset(self::OPERATORS[$expression[0]]) ? $expression[0] : '';
        [$first, $separator] = self::OPERATORS[$operator];
        $parts = [];

        foreach (explode(',', substr($expression, \strlen($operator))) as $spec) {
            $part = self::variable($spec, $variables, self::OPERATORS[$operator]);

            if ($part !== null) {
                $parts[] = $part;
            }
        }

        return $parts === [] ? '' : $first . implode($separator, $parts);
    }

    /**
     * Раскрыть одну переменную выражения.
     *
     * @param string $spec спецификация переменной (`name`, `name*`, `name:3`)
     * @param array<string, scalar|array<array-key, scalar>|null> $variables значения переменных
     * @param array{0: string, 1: string, 2: bool, 3: string, 4: bool} $rules правила оператора
     *
     * @return string|null подстановка или `null` для неопределённой переменной
     */
    private static function variable(string $spec, array $variables, array $rules): ?string
    {
        preg_match('/^([^:*]+)(\*|:(\d+))?$/', $spec, $match);
        $name = $match[1] ?? $spec;
        $value = $variables[$name] ?? null;

        if ($value === null || $value === []) {
            return null;
        }

        if (\is_array($value)) {
            return self::composite($name, $value, ($match[2] ?? '') === '*', $rules);
        }

        $string = self::prefix(self::scalar($value), (int) ($match[3] ?? 0));
        $encoded = self::encode($string, $rules[4]);

        if (!$rules[2]) {
            return $encoded;
        }

        return $name . ($string === '' ? $rules[3] : '=' . $encoded);
    }

    /**
     * Раскрыть список или ассоциативный массив.
     *
     * @param string $name имя переменной
     * @param non-empty-array<array-key, scalar> $value значение
     * @param bool $explode задан ли модификатор `*`
     * @param array{0: string, 1: string, 2: bool, 3: string, 4: bool} $rules правила оператора
     *
     * @return string подстановка
     */
    private static function composite(string $name, array $value, bool $explode, array $rules): string
    {
        $isList = array_is_list($value);
        $items = [];

        foreach ($value as $key => $item) {
            $encoded = self::encode(self::scalar($item), $rules[4]);

            if (!$isList) {
                $key = self::encode((string) $key, $rules[4]);
                $items[] = $explode ? $key . '=' . $encoded : $key . ',' . $encoded;

                continue;
            }

            $items[] = $explode && $rules[2] ? $name . ($encoded === '' ? $rules[3] : '=' . $encoded) : $encoded;
        }

        if ($explode) {
            return implode($rules[1], $items);
        }

        $joined = implode(',', $items);

        return $rules[2] ? $name . '=' . $joined : $joined;
    }

    /**
     * Привести скаляр к строке (логические значения — `true`/`false`).
     *
     * @param scalar $value значение
     *
     * @return string строковое представление
     */
    private static function scalar(bool|int|float|string $value): string
    {
        if (\is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }

    /**
     * Усечь значение до префикса из заданного числа символов (UTF-8).
     *
     * @param string $value значение
     * @param int $length длина префикса (0 — без усечения)
     *
     * @return string префикс значения
     */
    private static function prefix(string $value, int $length): string
    {
        return $length === 0 ? $value : mb_substr($value, 0, $length, 'UTF-8');
    }

    /**
     * Процентное кодирование значения.
     *
     * @param string $value значение
     * @param bool $reserved разрешены ли зарезервированные символы и готовые `%XX`
     *
     * @return string закодированное значение
     */
    private static function encode(string $value, bool $reserved): string
    {
        $encoded = rawurlencode($value);

        if (!$reserved) {
            return $encoded;
        }

        return (string) preg_replace_callback(
            '/%(?:3A|2F|3F|23|5B|5D|40|21|24|26|27|28|29|2A|2B|2C|3B|3D)|%25(?=[0-9A-Fa-f]{2})/',
            static fn (array $match): string => rawurldecode($match[0]),
            $encoded,
        );
    }
}
