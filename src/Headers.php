<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

/**
 * Неизменяемый регистронезависимый набор HTTP-заголовков.
 *
 * Имена заголовков сравниваются без учёта регистра (RFC 7230), исходное
 * написание имени сохраняется для вывода. Каждый заголовок может иметь несколько
 * значений. Все модифицирующие методы возвращают новый экземпляр — общий
 * экземпляр невозможно изменить незаметно для владельца.
 *
 * @api
 */
final class Headers
{
    /**
     * Нормализованное (lowercase) имя → [оригинальное имя, список значений].
     *
     * @var array<string, array{0: string, 1: list<string>}>
     */
    private array $items = [];

    /**
     * @param iterable<string, string|list<string>> $headers пары «имя → значение(я)»
     */
    public function __construct(iterable $headers = [])
    {
        foreach ($headers as $name => $value) {
            $this->set($name, $value);
        }
    }

    /**
     * Собрать набор из групп «исходное имя → значения».
     *
     * В отличие от конструктора принимает имена любого вида, в том числе
     * числовые, которые PHP превратил бы в целочисленные ключи массива.
     *
     * @param iterable<array{0: string, 1: string|list<string>}> $groups группы заголовков
     *
     * @return self набор заголовков
     *
     * @internal
     */
    public static function fromGroups(iterable $groups): self
    {
        $headers = new self();

        foreach ($groups as [$name, $values]) {
            $headers->set($name, $values);
        }

        return $headers;
    }

    /**
     * Записать заголовок «на месте» при построении (используется только в конструкторе).
     *
     * @param string $name имя заголовка
     * @param string|array<array-key, string> $value значение или список значений
     */
    private function set(string $name, string|array $value): void
    {
        $key = strtolower($name);
        $this->items[$key] = [$name, $this->normalizeValues($value)];
    }

    /**
     * Есть ли заголовок с указанным именем.
     *
     * @param string $name имя заголовка (регистр не важен)
     *
     * @return bool `true`, если заголовок присутствует
     */
    public function has(string $name): bool
    {
        return isset($this->items[strtolower($name)]);
    }

    /**
     * Значения заголовка.
     *
     * @param string $name имя заголовка (регистр не важен)
     *
     * @return list<string> список значений (пустой, если заголовка нет)
     */
    public function get(string $name): array
    {
        return $this->items[strtolower($name)][1] ?? [];
    }

    /**
     * Первое значение заголовка или значение по умолчанию.
     *
     * @param string $name имя заголовка (регистр не важен)
     * @param string|null $default значение, если заголовок отсутствует
     *
     * @return string|null первое значение либо значение по умолчанию
     */
    public function first(string $name, ?string $default = null): ?string
    {
        return $this->items[strtolower($name)][1][0] ?? $default;
    }

    /**
     * Значения заголовка, объединённые запятой (как в одной строке заголовка).
     *
     * @param string $name имя заголовка (регистр не важен)
     *
     * @return string объединённые значения (пустая строка, если заголовка нет)
     */
    public function line(string $name): string
    {
        return implode(', ', $this->get($name));
    }

    /**
     * Копия с добавленным значением (существующие значения сохраняются).
     *
     * @param string $name имя заголовка
     * @param string|array<array-key, string> $value значение или список значений
     *
     * @return self новый экземпляр
     */
    public function withAdded(string $name, string|array $value): self
    {
        $clone = clone $this;
        $key = strtolower($name);
        $existing = $clone->items[$key] ?? [$name, []];
        $clone->items[$key] = [$existing[0], [...$existing[1], ...$this->normalizeValues($value)]];

        return $clone;
    }

    /**
     * Копия с заменой значения заголовка.
     *
     * @param string $name имя заголовка
     * @param string|array<array-key, string> $value значение или список значений
     *
     * @return self новый экземпляр
     */
    public function with(string $name, string|array $value): self
    {
        $clone = clone $this;
        $clone->items[strtolower($name)] = [$name, $this->normalizeValues($value)];

        return $clone;
    }

    /**
     * Копия без указанного заголовка.
     *
     * @param string $name имя заголовка (регистр не важен)
     *
     * @return self новый экземпляр
     */
    public function without(string $name): self
    {
        $clone = clone $this;
        unset($clone->items[strtolower($name)]);

        return $clone;
    }

    /**
     * Все заголовки как «имя → список значений» (в исходном написании имён).
     *
     * @return array<string, list<string>> карта заголовков
     */
    public function all(): array
    {
        $result = [];

        foreach ($this->items as [$name, $values]) {
            $result[$name] = $values;
        }

        return $result;
    }

    /**
     * Заголовки в формате cURL — список строк «Имя: значение».
     *
     * @return list<string> строки заголовков для `CURLOPT_HTTPHEADER`
     */
    public function toLines(): array
    {
        $lines = [];

        foreach ($this->items as [$name, $values]) {
            foreach ($values as $value) {
                $lines[] = $name . ': ' . $value;
            }
        }

        return $lines;
    }

    /**
     * Пустой ли набор заголовков.
     *
     * @return bool `true`, если заголовков нет
     */
    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    /**
     * Привести значение к списку строк без переводов строк (защита от инъекции заголовков).
     *
     * @param string|array<array-key, string> $value значение или список значений
     *
     * @return list<string> очищенные значения
     */
    private function normalizeValues(string|array $value): array
    {
        $values = \is_array($value) ? $value : [$value];
        $result = [];

        foreach ($values as $item) {
            $result[] = trim(str_replace(["\r", "\n"], '', $item));
        }

        return $result;
    }
}
