<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Handler;

use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\Exception\ResponseSizeException;
use CloudCastle\Curl\PoolResult;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Timing;

/**
 * Итог завершённого обмена мульти-дескриптора: ответ или причина отказа.
 *
 * Превышение лимита размера и сетевая ошибка cURL превращаются в отклонённый
 * {@see PoolResult} (адрес и текст ошибки маскируются), иначе из накопленных
 * заголовков и тела собирается {@see Response}.
 *
 * @internal
 */
final class ExchangeOutcome
{
    /**
     * @param Redactor|null $redactor редактор секретов для сообщений об ошибках (`null` — стандартный)
     */
    public function __construct(private ?Redactor $redactor = null)
    {
    }

    /**
     * Построить результат обмена.
     *
     * @param Request $request запрос
     * @param ResponseAccumulator $accumulator накопитель ответа
     * @param int $errno код ошибки cURL
     * @param string $error текст ошибки cURL
     * @param mixed $info результат `curl_getinfo`
     *
     * @return PoolResult результат запроса
     */
    public function resolve(
        Request $request,
        ResponseAccumulator $accumulator,
        int $errno,
        string $error,
        mixed $info,
    ): PoolResult {
        if ($accumulator->overflowed()) {
            return PoolResult::rejected(ResponseSizeException::exceeded($request->options()->maxResponseSize()));
        }

        if ($errno !== 0 && !$accumulator->aborted()) {
            $redactor = $this->redactor ??= new Redactor();

            return PoolResult::rejected(NetworkException::fromCurl(
                $request->method(),
                $redactor->redactUrl((string) $request->uri()),
                $redactor->redactString($error),
                $errno,
            ));
        }

        return PoolResult::fulfilled($this->response($request, $accumulator, \is_array($info) ? $info : []));
    }

    /**
     * Собрать ответ из накопленных заголовков, тела и сведений cURL.
     *
     * @param Request $request запрос
     * @param ResponseAccumulator $accumulator накопитель ответа
     * @param array<array-key, mixed> $info сведения `curl_getinfo`
     *
     * @return Response ответ
     */
    private function response(Request $request, ResponseAccumulator $accumulator, array $info): Response
    {
        $head = HeaderParser::parse($accumulator->headerLines());
        $status = $head['status'] > 0 ? $head['status'] : $this->httpCode($info);
        $sink = $accumulator->usesSink() && \is_string($request->sink()) ? $request->sink() : null;

        return new Response(
            $status,
            $head['reason'],
            $head['headers'],
            $accumulator->body(),
            Timing::fromCurlInfo($info),
            isset($info['url']) && \is_string($info['url']) ? $info['url'] : '',
            $sink,
            $info,
        );
    }

    /**
     * Прочитать код состояния из сведений cURL.
     *
     * @param array<array-key, mixed> $info сведения `curl_getinfo`
     *
     * @return int код состояния или `0`
     */
    private function httpCode(array $info): int
    {
        return isset($info['http_code']) && is_numeric($info['http_code']) ? (int) $info['http_code'] : 0;
    }
}
