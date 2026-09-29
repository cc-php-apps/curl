<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Har;

use CloudCastle\Curl\Exception\JsonException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Middleware\HistoryMiddleware;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Security\Redactor;
use DateTimeImmutable;
use stdClass;

/**
 * Экспорт истории обменов в формат HAR 1.2 (HTTP Archive).
 *
 * HAR открывается в инструментах разработчика браузеров, Charles, Fiddler и
 * воспроизводится {@see HarHandler}. Секретные заголовки и параметры адреса
 * маскируются {@see Redactor}; обмены, завершившиеся исключением, в архив не
 * попадают (у них нет ответа).
 *
 * @api
 */
final class HarExporter
{
    /**
     * @param Redactor $redactor маскирование секретов
     */
    public function __construct(private readonly Redactor $redactor = new Redactor())
    {
    }

    /**
     * Сформировать HAR-документ из истории.
     *
     * @param HistoryMiddleware $history журнал обменов
     *
     * @return string JSON-документ HAR 1.2
     *
     * @throws JsonException если данные не кодируются в JSON
     */
    public function export(HistoryMiddleware $history): string
    {
        $entries = [];

        foreach ($history->entries() as $entry) {
            if ($entry['response'] instanceof Response) {
                $entries[] = $this->entry($entry['request'], $entry['response'], $entry['started'], $entry['duration']);
            }
        }

        $document = ['log' => [
            'version' => '1.2',
            'creator' => ['name' => 'cloud-castle/curl', 'version' => '2'],
            'entries' => $entries,
        ]];

        try {
            return json_encode(
                $document,
                JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            );
        } catch (\JsonException $e) {
            throw JsonException::encodeFailed($e->getMessage());
        }
    }

    /**
     * Запись HAR для одного обмена.
     *
     * @param Request $request запрос
     * @param Response $response ответ
     * @param float $started момент начала (Unix, секунды)
     * @param float $duration длительность в секундах
     *
     * @return array<string, mixed> запись `log.entries[]`
     */
    private function entry(Request $request, Response $response, float $started, float $duration): array
    {
        $milliseconds = round($duration * 1000.0, 3);

        return [
            'startedDateTime' => (new DateTimeImmutable('@' . sprintf('%.6F', $started)))->format('Y-m-d\TH:i:s.vP'),
            'time' => $milliseconds,
            'request' => [
                'method' => $request->method(),
                'url' => $this->redactor->redactUrl((string) $request->uri()),
                'httpVersion' => 'HTTP/1.1',
                'cookies' => [],
                'headers' => $this->headers($this->redactor->redactHeaders($request->headers())),
                'queryString' => $this->query($request->uri()->query()),
                'headersSize' => -1,
                'bodySize' => \strlen($request->body()->preview(PHP_INT_MAX)),
            ],
            'response' => [
                'status' => $response->status(),
                'statusText' => $response->reason(),
                'httpVersion' => 'HTTP/1.1',
                'cookies' => [],
                'headers' => $this->headers($this->redactor->redactHeaders($response->headers())),
                'content' => [
                    'size' => \strlen($response->body()),
                    'mimeType' => $response->header('Content-Type'),
                    'text' => $response->body(),
                ],
                'redirectURL' => $response->header('Location'),
                'headersSize' => -1,
                'bodySize' => \strlen($response->body()),
            ],
            'cache' => new stdClass(),
            'timings' => ['send' => 0, 'wait' => $milliseconds, 'receive' => 0],
        ];
    }

    /**
     * Заголовки в формате HAR.
     *
     * @param Headers $headers заголовки
     *
     * @return list<array{name: string, value: string}> пары «имя — значение»
     */
    private function headers(Headers $headers): array
    {
        $result = [];

        foreach ($headers->all() as $name => $values) {
            foreach ($values as $value) {
                $result[] = ['name' => $name, 'value' => $value];
            }
        }

        return $result;
    }

    /**
     * Параметры строки запроса в формате HAR (значения маскируются как в адресе).
     *
     * @param string $query строка запроса
     *
     * @return list<array{name: string, value: string}> пары «имя — значение»
     */
    private function query(string $query): array
    {
        $result = [];

        foreach (explode('&', $query) as $pair) {
            if ($pair !== '') {
                $separator = strpos($pair, '=');
                $name = $separator === false ? $pair : substr($pair, 0, $separator);
                $value = $separator === false ? '' : substr($pair, $separator + 1);
                $result[] = [
                    'name' => rawurldecode($name),
                    'value' => $this->redactor->redactString(rawurldecode($value)),
                ];
            }
        }

        return $result;
    }
}
