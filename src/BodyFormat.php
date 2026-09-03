<?php

declare(strict_types=1);

namespace CloudCastle\Curl;

use CloudCastle\Curl\Exception\ResponseFormatException;
use CloudCastle\Parser\Json\Json;
use CloudCastle\Parser\Xml\Xml;

/**
 * Формат тела ответа, поддающийся автоматическому разбору.
 *
 * Используется {@see Response::parsed()} для определения, во что разбирать тело:
 * по заголовку `Content-Type` и по самому содержимому. Если оба признака заданы
 * и противоречат друг другу, разбор считается неоднозначным.
 *
 * @api
 */
enum BodyFormat: string
{
    case Json = 'json';
    case Xml = 'xml';
    case Yaml = 'yaml';
    case Neon = 'neon';

    /**
     * Определить формат по значению заголовка `Content-Type`.
     *
     * @param string $contentType значение заголовка (регистр и параметры не важны)
     *
     * @return self|null формат или `null`, если тип не распознан
     */
    public static function fromContentType(string $contentType): ?self
    {
        $type = strtolower($contentType);

        foreach (self::cases() as $format) {
            if (str_contains($type, $format->value)) {
                return $format;
            }
        }

        return null;
    }

    /**
     * Определить формат по содержимому тела (осторожная эвристика).
     *
     * Распознаются только надёжные маркеры структуры: JSON (`{`/`[`) и XML (`<`)
     * при подтверждении валидатором. YAML и NEON по содержимому не угадываются —
     * они слишком всеядны и дали бы ложные срабатывания.
     *
     * @param string $body тело ответа
     *
     * @return self|null формат или `null`, если содержимое не распознано
     */
    public static function fromContent(string $body): ?self
    {
        $trimmed = ltrim($body);

        if ($trimmed === '') {
            return null;
        }

        $first = $trimmed[0];

        if (($first === '{' || $first === '[') && Json::isValid($body)) {
            return self::Json;
        }

        if ($first === '<' && Xml::isValid($body)) {
            return self::Xml;
        }

        return null;
    }

    /**
     * Определить формат тела по заголовку и содержимому вместе.
     *
     * @param string $contentType значение заголовка `Content-Type`
     * @param string $body тело ответа
     *
     * @return self|null согласованный формат или `null`, если формат не распознан
     *
     * @throws ResponseFormatException если заголовок и содержимое противоречат друг другу
     */
    public static function detect(string $contentType, string $body): ?self
    {
        $byType = self::fromContentType($contentType);
        $byContent = self::fromContent($body);

        if (!$byType instanceof self) {
            return $byContent;
        }

        if ($byContent instanceof self && $byType !== $byContent) {
            throw ResponseFormatException::ambiguous($byType->value, $byContent->value);
        }

        return $byType;
    }
}
