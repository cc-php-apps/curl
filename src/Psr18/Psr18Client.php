<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Psr18;

use CloudCastle\Curl\Body;
use CloudCastle\Curl\Client;
use CloudCastle\Curl\Contract\CurlExceptionInterface;
use CloudCastle\Curl\Exception\NetworkException;
use CloudCastle\Curl\HttpVersion;
use CloudCastle\Curl\Request;
use CloudCastle\Curl\Response;
use CloudCastle\Curl\Uri;
use LogicException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * PSR-18 клиент поверх {@see Client}.
 *
 * Принимает PSR-7 запрос, выполняет его через конвейер клиента (повторы,
 * перенаправления, защита от SSRF, cookie и прочие звенья) и возвращает PSR-7
 * ответ, созданный переданными PSR-17 фабриками. Ответы 4xx/5xx возвращаются
 * как есть (требование PSR-18). Сетевые сбои выбрасываются как
 * {@see NetworkError}, ошибки построения запроса — как {@see RequestError}.
 * Тело, сохранённое в файл, отдаётся потоком из файла без загрузки в память.
 *
 * @api
 */
final class Psr18Client implements ClientInterface
{
    /**
     * Известные реализации PSR-17 для автообнаружения (класс реализует обе фабрики).
     */
    private const KNOWN_FACTORIES = [
        [\CloudCastle\Http\Response\ResponseFactory::class, \CloudCastle\Http\Response\StreamFactory::class],
        ['Nyholm\\Psr7\\Factory\\Psr17Factory', 'Nyholm\\Psr7\\Factory\\Psr17Factory'],
        [\GuzzleHttp\Psr7\HttpFactory::class, \GuzzleHttp\Psr7\HttpFactory::class],
        ['Laminas\\Diactoros\\ResponseFactory', 'Laminas\\Diactoros\\StreamFactory'],
    ];

    /**
     * @param Client $client клиент, выполняющий запросы
     * @param ResponseFactoryInterface $responseFactory фабрика PSR-7 ответов
     * @param StreamFactoryInterface $streamFactory фабрика PSR-7 потоков
     */
    public function __construct(
        private readonly Client $client,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    /**
     * Создать клиент, найдя установленную реализацию PSR-17 автоматически.
     *
     * Проверяются cloud-castle/http-response, nyholm/psr7, guzzlehttp/psr7 и
     * laminas/laminas-diactoros — в этом порядке.
     *
     * @param Client|null $client клиент или `null` для {@see Client::create()}
     * @param list<array{0: string, 1: string}> $candidates пары «класс фабрики ответов — класс фабрики потоков»
     *
     * @return self PSR-18 клиент
     *
     * @throws LogicException если ни одна реализация PSR-17 не установлена
     */
    public static function discover(?Client $client = null, array $candidates = self::KNOWN_FACTORIES): self
    {
        foreach ($candidates as [$responseClass, $streamClass]) {
            if (
                is_a($responseClass, ResponseFactoryInterface::class, true)
                && is_a($streamClass, StreamFactoryInterface::class, true)
            ) {
                return new self($client ?? Client::create(), new $responseClass(), new $streamClass());
            }
        }

        throw new LogicException('Не найдена реализация PSR-17: установите, например, cloud-castle/http-response.');
    }

    /**
     * {@inheritDoc}
     *
     * @throws NetworkError при сетевом сбое
     * @throws RequestError если запрос некорректен или отклонён (например, защитой от SSRF)
     */
    #[\Override]
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        try {
            $response = $this->client->send($this->toInternal($request));
        } catch (NetworkException $e) {
            throw new NetworkError($e->getMessage(), $request, $e);
        } catch (CurlExceptionInterface $e) {
            throw new RequestError($e->getMessage(), $request, $e);
        }

        return $this->toPsr($response);
    }

    /**
     * Преобразовать PSR-7 запрос во внутренний.
     *
     * @param RequestInterface $request PSR-7 запрос
     *
     * @return Request внутренний запрос
     */
    private function toInternal(RequestInterface $request): Request
    {
        $headers = $this->client->headers();

        foreach ($request->getHeaders() as $name => $values) {
            $headers = $headers->with((string) $name, array_values($values));
        }

        $body = (string) $request->getBody();
        $version = HttpVersion::tryFrom($request->getProtocolVersion()) ?? HttpVersion::Default;
        $method = strtoupper($request->getMethod());

        return new Request(
            $method === '' ? 'GET' : $method,
            Uri::parse((string) $request->getUri()),
            $headers,
            $body === '' ? null : Body::raw($body),
            null,
            $this->client->options()->with(httpVersion: $version),
        );
    }

    /**
     * Преобразовать внутренний ответ в PSR-7.
     *
     * @param Response $response внутренний ответ
     *
     * @return ResponseInterface PSR-7 ответ
     */
    private function toPsr(Response $response): ResponseInterface
    {
        $psr = $this->responseFactory->createResponse($response->status(), $response->reason());

        foreach ($response->headers()->all() as $name => $values) {
            $psr = $psr->withHeader($name, $values);
        }

        $sink = $response->sinkPath();
        $stream = $sink === null
            ? $this->streamFactory->createStream($response->body())
            : $this->streamFactory->createStreamFromFile($sink);

        return $psr->withBody($stream);
    }
}
