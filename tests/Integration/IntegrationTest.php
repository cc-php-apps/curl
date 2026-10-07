<?php

declare(strict_types=1);

namespace CloudCastle\Curl\Tests\Integration;

use CloudCastle\Curl\Client;
use CloudCastle\Curl\Cookie\CookieJar;
use CloudCastle\Curl\PendingRequest;
use CloudCastle\Curl\RequestOptions;
use CloudCastle\Curl\Security\Redactor;
use CloudCastle\Curl\Tuning;
use CloudCastle\Curl\VerboseLog;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Интеграционные тесты против реального локального сервера `php -S` — проверяют
 * настоящий транспорт cURL (симуляция не активна).
 */
#[CoversNothing]
final class IntegrationTest extends TestCase
{
    /** @var resource|null */
    private static $process;

    private static string $base = '';

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        $port = 8000 + random_int(0, 900);
        self::$base = 'http://127.0.0.1:' . $port;
        $router = __DIR__ . '/../Fixtures/server.php';
        $descriptors = [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']];
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $port, $router],
            $descriptors,
            $pipes,
        );

        if (!is_resource($process)) {
            self::markTestSkipped('Не удалось запустить php -S для интеграционных тестов.');
        }

        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        self::$process = $process;
        self::waitForServer();
    }

    #[\Override]
    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$process)) {
            proc_terminate(self::$process);
            proc_close(self::$process);
            self::$process = null;
        }
    }

    private static function waitForServer(): void
    {
        for ($i = 0; $i < 50; ++$i) {
            $connection = @fsockopen('127.0.0.1', (int) parse_url(self::$base, PHP_URL_PORT), timeout: 0.1);

            if (is_resource($connection)) {
                fclose($connection);

                return;
            }

            usleep(100_000);
        }

        self::markTestSkipped('Сервер php -S не поднялся вовремя.');
    }

    private function request(string $path): PendingRequest
    {
        return Client::create()->request(self::$base . $path)->withPrivateNetwork();
    }

    public function testGet(): void
    {
        $response = $this->request('/get')->get();

        self::assertSame(200, $response->status());
        self::assertSame('hello', $response->body());
        self::assertSame('GET', $response->header('X-Method'));
        self::assertGreaterThan(0.0, $response->timing()->total());
    }

    public function testPostEchoesBody(): void
    {
        $response = $this->request('/echo')->withRawBody('payload-data')->post();

        self::assertSame('payload-data', $response->body());
    }

    public function testJsonDecode(): void
    {
        $data = $this->request('/json')->get()->json();

        self::assertSame(['ok' => true, 'n' => 42], $data);
    }

    public function testCustomHeadersSent(): void
    {
        $response = $this->request('/headers')->withHeader('X-Custom', 'integration')->get();
        $received = $response->json();

        self::assertIsArray($received);
        self::assertSame('integration', $received['x-custom'] ?? null);
    }

    public function testFollowsRedirect(): void
    {
        $response = $this->request('/redirect')->get();

        self::assertSame(200, $response->status());
        self::assertSame('hello', $response->body());
    }

    public function testDoesNotFollowWhenDisabled(): void
    {
        $response = $this->request('/redirect')->withoutRedirects()->get();

        self::assertSame(302, $response->status());
    }

    public function testNotFoundStatus(): void
    {
        $response = $this->request('/status?code=404')->get();

        self::assertSame(404, $response->status());
        self::assertTrue($response->isClientError());
    }

    public function testDownloadToFile(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'dl');

        try {
            $response = $this->request('/download')->withSink($path)->get();

            self::assertSame($path, $response->sinkPath());
            self::assertSame(4096, strlen((string) file_get_contents($path)));
        } finally {
            @unlink($path);
        }
    }

    public function testUploadFromFile(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, 'file-upload-body');

        try {
            $response = $this->request('/echo')->withFile($path)->put();

            self::assertSame('file-upload-body', $response->body());
        } finally {
            @unlink($path);
        }
    }

    public function testMultipartUpload(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'mp');
        file_put_contents($path, 'x');

        try {
            $response = $this->request('/echo')->withMultipart(['field' => 'value'], ['file' => $path])->post();

            self::assertStringContainsString('value', $response->body());
        } finally {
            @unlink($path);
        }
    }

    public function testCookieJarPersistsAcrossRequests(): void
    {
        $jar = new CookieJar();
        $client = Client::create()->withCookieJar($jar);

        $client->request(self::$base . '/set-cookie')->withPrivateNetwork()->get();

        self::assertSame(1, $jar->count());
        self::assertSame('sid=integration', $jar->cookieHeader(\CloudCastle\Curl\Uri::parse(self::$base . '/get')));
    }

    public function testConcurrentPool(): void
    {
        $options = (new RequestOptions())->with(allowPrivateNetwork: true);
        $pool = Client::create($options)->pool(4);

        for ($i = 0; $i < 8; ++$i) {
            $pool->add('r' . $i, Client::create($options)->request(self::$base . '/get')->build());
        }

        $results = $pool->send();

        self::assertCount(8, $results);

        foreach ($results as $result) {
            self::assertSame('hello', $result->responseOrThrow()->body());
        }
    }

    public function testDnsFailureRaisesNetworkException(): void
    {
        $this->expectException(\CloudCastle\Curl\Exception\NetworkException::class);
        Client::create()
            ->request('https://nonexistent.invalid.test.example/')
            ->withoutSsrfProtection()
            ->withTimeout(5.0)
            ->get();
    }

    public function testVerboseLogMasksSecretsInRealCurlOutput(): void
    {
        $output = '';
        $log = new VerboseLog(static function (string $text) use (&$output): void {
            $output .= $text;
        }, (new Redactor(['X-Secret-Key']))->withSecret('pass-123'));
        $client = Client::create((new RequestOptions())->with(tuning: new Tuning(verbose: $log)));
        $base = str_replace('http://', 'http://user:pass-123@', self::$base);

        $client->request($base . '/headers')->withPrivateNetwork()
            ->withHeader('Authorization', 'Bearer token-abc')
            ->withHeader('X-Secret-Key', 'key-xyz')
            ->get();
        $pool = $client->pool(2);
        $pool->add('a', $client->request(self::$base . '/get?password=pass-123')->withPrivateNetwork()->build());
        $pool->send();

        self::assertStringContainsString('> GET /headers', $output);
        self::assertStringContainsString('GET /get?password=***', $output);
        self::assertStringContainsString('Authorization: ***', $output);
        self::assertStringContainsString('X-Secret-Key: ***', $output);
        self::assertStringNotContainsString('token-abc', $output);
        self::assertStringNotContainsString('key-xyz', $output);
        self::assertStringNotContainsString('pass-123', $output);
        self::assertStringNotContainsString(base64_encode('user:pass-123'), $output);
    }
}
