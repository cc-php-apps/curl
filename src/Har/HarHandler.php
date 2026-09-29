<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Har;

use CloudCastle\Curl\Contract\HandlerInterface;
use CloudCastle\Curl\Exception\JsonException;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Headers;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;

/**
 * Обработчик, воспроизводящий ответы из HAR-архива без обращения к сети.
 *
 * Подходит для детерминированных тестов и офлайн-разработки: архив
 * записывается в браузере или {@see HarExporter}, а затем запросы
 * сопоставляются с записями по методу и адресу. Одинаковые запросы получают
 * записанные ответы по очереди; когда очередь исчерпана, повторяется последний.
 * Тело в base64 (`content.encoding`) декодируется.
 *
 * @api
 */
final class HarHandler implements HandlerInterface
{
    /**
     * @var array<string, list<Response>> ответы по ключу «МЕТОД адрес»
     */
    private array $responses = [];

    /**
     * @var array<string, int> число выданных ответов по ключу
     */
    private array $served = [];

    /**
     * @param string $har JSON-документ HAR
     *
     * @throws JsonException если документ не является корректным JSON
     */
    public function __construct(string $har)
    {
        try {
            /** @var array{log?: array{entries?: list<array{request: array{method: string, url: string}, response: array{status: int, statusText?: string, headers?: list<array{name: string, value: string}>, content?: array{text?: string, encoding?: string}}}>}} $document */
            $document = json_decode($har, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw JsonException::decodeFailed($e->getMessage());
        }

        foreach ($document['log']['entries'] ?? [] as $entry) {
            $key = strtoupper($entry['request']['method']) . ' ' . $entry['request']['url'];
            $this->responses[$key][] = $this->response($entry['response']);
        }
    }

    /**
     * Создать обработчик из HAR-файла.
     *
     * @param string $path путь к файлу `.har`
     *
     * @return self обработчик
     *
     * @throws NetworkException если файл не читается
     * @throws JsonException если содержимое не является корректным JSON
     */
    public static function fromFile(string $path): self
    {
        $har = @file_get_contents($path);

        if ($har === false) {
            throw new NetworkException(sprintf('Не удалось прочитать HAR-файл "%s".', $path));
        }

        return new self($har);
    }

    /**
     * {@inheritDoc}
     *
     * @throws NetworkException если в архиве нет ответа на запрос
     */
    #[\Override]
    public function handle(Request $request): Response
    {
        $key = sprintf('%s %s', $request->method(), $request->uri());
        $queue = $this->responses[$key] ?? [];

        if ($queue === []) {
            throw new NetworkException(sprintf('В HAR-архиве нет ответа на запрос %s.', $key));
        }

        $index = $this->served[$key] ?? 0;
        $this->served[$key] = $index + 1;

        return $queue[min($index, \count($queue) - 1)];
    }

    /**
     * Построить ответ из записи HAR.
     *
     * @param array{
     *     status: int,
     *     statusText?: string,
     *     headers?: list<array{name: string, value: string}>,
     *     content?: array{text?: string, encoding?: string}
     * } $data запись `response`
     *
     * @return Response ответ
     */
    private function response(array $data): Response
    {
        $headers = new Headers();

        foreach ($data['headers'] ?? [] as $header) {
            $headers = $headers->withAdded($header['name'], $header['value']);
        }

        $text = $data['content']['text'] ?? '';
        $body = ($data['content']['encoding'] ?? '') === 'base64' ? (string) base64_decode($text, true) : $text;

        return new Response($data['status'], $data['statusText'] ?? '', $headers, $body);
    }
}
