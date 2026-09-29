<?php

declare(strict_types=1);

/**
 * Сравнительный прогон cloud-castle/curl против аналогов на ОДИНАКОВЫХ
 * операциях через реальную сеть (локальный `php -S` и неблокирующий сервер задержек):
 * последовательные GET, POST JSON, конкурентная пачка медленных запросов,
 * потоковая загрузка большого файла, память и утечки (в изолированных
 * процессах), а также автоматические проверки безопасности и метрики качества
 * исходного кода, вычисляемые по установленным пакетам.
 *
 * Пишет результаты в var/comparison/results.json для benchmarks/generate.php.
 *
 * @internal инструмент разработки
 */

require __DIR__ . '/bootstrap.php';

use CloudCastle\Curl\Client;
use CloudCastle\Curl\Exception\CurlException;
use CloudCastle\Curl\RequestOptions;
use GuzzleHttp\Psr7\HttpFactory;
use Symfony\Component\HttpClient\HttpClient;

const SEQUENTIAL = 300;
const CONCURRENT = 24;
const DELAY_MS = 100;
const DOWNLOAD_MB = 16;
const LEAK_WARMUP = 50;
const LEAK_REQUESTS = 600;
const RUNS = 7;

/**
 * Единый набор операций, реализованный штатным API каждой библиотеки.
 *
 * @return array<string, \Closure(): array{
 *     get: \Closure(string): string,
 *     post: \Closure(string, array<string, mixed>): string,
 *     concurrent: \Closure(list<string>): int,
 *     download: \Closure(string, string): void,
 *     headers: \Closure(string, array<string, string>): string,
 *     follow: \Closure(string, array<string, string>): string
 * }>
 */
function adapters(): array
{
    return [
        'cloud-castle/curl' => static function (): array {
            $client = Client::create((new RequestOptions())->with(allowPrivateNetwork: true));

            return [
                'get' => static fn (string $url): string => $client->request($url)->get()->body(),
                'post' => static fn (string $url, array $data): string => $client->request($url)->withJson($data)->post()->body(),
                'concurrent' => static function (array $urls) use ($client): int {
                    $pool = $client->pool(CONCURRENT);

                    foreach ($urls as $url) {
                        $pool->addRequest($client->request($url)->build());
                    }

                    return count(array_filter($pool->send(), static fn ($result): bool => $result->isFulfilled()));
                },
                'download' => static function (string $url, string $file) use ($client): void {
                    $client->request($url)->withSink($file)->get();
                },
                'headers' => static fn (string $url, array $headers): string => $client->request($url)->withHeaders($headers)->get()->body(),
                'follow' => static fn (string $url, array $headers): string => $client->request($url)->withHeaders($headers)->get()->body(),
            ];
        },
        'guzzlehttp/guzzle' => static function (): array {
            $client = new \GuzzleHttp\Client(['http_errors' => false]);

            return [
                'get' => static fn (string $url): string => (string) $client->get($url)->getBody(),
                'post' => static fn (string $url, array $data): string => (string) $client->post($url, ['json' => $data])->getBody(),
                'concurrent' => static function (array $urls) use ($client): int {
                    $promises = array_map(static fn (string $url) => $client->getAsync($url), $urls);

                    return count(\GuzzleHttp\Promise\Utils::all($promises)->wait());
                },
                'download' => static function (string $url, string $file) use ($client): void {
                    $client->get($url, ['sink' => $file]);
                },
                'headers' => static fn (string $url, array $headers): string => (string) $client->get($url, ['headers' => $headers])->getBody(),
                'follow' => static fn (string $url, array $headers): string => (string) $client->get($url, ['headers' => $headers])->getBody(),
            ];
        },
        'symfony/http-client' => static function (): array {
            $client = HttpClient::create();

            return [
                'get' => static fn (string $url): string => $client->request('GET', $url)->getContent(false),
                'post' => static fn (string $url, array $data): string => $client->request('POST', $url, ['json' => $data])->getContent(false),
                'concurrent' => static function (array $urls) use ($client): int {
                    $responses = array_map(static fn (string $url) => $client->request('GET', $url), $urls);

                    return count(array_filter($responses, static fn ($response): bool => $response->getContent(false) !== ''));
                },
                'download' => static function (string $url, string $file) use ($client): void {
                    $response = $client->request('GET', $url);
                    $handle = fopen($file, 'wb');

                    foreach ($client->stream($response) as $chunk) {
                        fwrite($handle, $chunk->getContent());
                    }

                    fclose($handle);
                },
                'headers' => static fn (string $url, array $headers): string => $client->request('GET', $url, ['headers' => $headers])->getContent(false),
                'follow' => static fn (string $url, array $headers): string => $client->request('GET', $url, ['headers' => $headers])->getContent(false),
            ];
        },
        'kriswallsmith/buzz' => static function (): array {
            $factory = new HttpFactory();
            $browser = new \Buzz\Browser(new \Buzz\Client\Curl($factory, ['allow_redirects' => true]), $factory);

            return [
                'get' => static fn (string $url): string => (string) $browser->get($url)->getBody(),
                'post' => static fn (string $url, array $data): string => (string) $browser->post(
                    $url,
                    ['Content-Type' => 'application/json'],
                    json_encode($data, JSON_THROW_ON_ERROR),
                )->getBody(),
                'concurrent' => static function (array $urls) use ($factory): int {
                    $multi = new \Buzz\Client\MultiCurl($factory);
                    $done = 0;

                    foreach ($urls as $url) {
                        $multi->sendAsyncRequest($factory->createRequest('GET', $url), ['callback' => static function () use (&$done): void {
                            ++$done;
                        }]);
                    }

                    $multi->flush();

                    return $done;
                },
                'download' => static function (string $url, string $file) use ($browser): void {
                    file_put_contents($file, (string) $browser->get($url)->getBody());
                },
                'headers' => static fn (string $url, array $headers): string => (string) $browser->get($url, $headers)->getBody(),
                'follow' => static fn (string $url, array $headers): string => (string) $browser->get($url, $headers)->getBody(),
            ];
        },
        'php-http/curl-client' => static function (): array {
            $factory = new HttpFactory();
            $client = new \Http\Client\Curl\Client($factory, $factory, [CURLOPT_FOLLOWLOCATION => true]);
            $request = static function (string $method, string $url, array $headers = [], string $body = '') use ($factory) {
                $request = $factory->createRequest($method, $url)->withBody($factory->createStream($body));

                foreach ($headers as $name => $value) {
                    $request = $request->withHeader($name, $value);
                }

                return $request;
            };

            return [
                'get' => static fn (string $url): string => (string) $client->sendRequest($request('GET', $url))->getBody(),
                'post' => static fn (string $url, array $data): string => (string) $client->sendRequest(
                    $request('POST', $url, ['Content-Type' => 'application/json'], json_encode($data, JSON_THROW_ON_ERROR)),
                )->getBody(),
                'concurrent' => static function (array $urls) use ($client, $request): int {
                    $promises = array_map(static fn (string $url) => $client->sendAsyncRequest($request('GET', $url)), $urls);

                    return count(array_map(static fn ($promise) => $promise->wait(), $promises));
                },
                'download' => static function (string $url, string $file) use ($client, $request): void {
                    $body = $client->sendRequest($request('GET', $url))->getBody();
                    $handle = fopen($file, 'wb');

                    while (!$body->eof()) {
                        fwrite($handle, $body->read(65536));
                    }

                    fclose($handle);
                },
                'headers' => static fn (string $url, array $headers): string => (string) $client->sendRequest($request('GET', $url, $headers))->getBody(),
                'follow' => static fn (string $url, array $headers): string => (string) $client->sendRequest($request('GET', $url, $headers))->getBody(),
            ];
        },
        'php-curl-class/php-curl-class' => static function (): array {
            $curl = new \Curl\Curl();
            $curl->setFollowLocation(true);

            return [
                'get' => static function (string $url) use ($curl): string {
                    $curl->get($url);

                    return (string) $curl->rawResponse;
                },
                'post' => static function (string $url, array $data): string {
                    $curl = new \Curl\Curl();
                    $curl->setHeader('Content-Type', 'application/json');
                    $curl->post($url, $data);
                    $body = (string) $curl->rawResponse;
                    $curl->close();

                    return $body;
                },
                'concurrent' => static function (array $urls): int {
                    $multi = new \Curl\MultiCurl();
                    $multi->setConcurrency(CONCURRENT);
                    $done = 0;
                    $multi->success(static function () use (&$done): void {
                        ++$done;
                    });

                    foreach ($urls as $url) {
                        $multi->addGet($url);
                    }

                    $multi->start();

                    return $done;
                },
                'download' => static function (string $url, string $file): void {
                    $curl = new \Curl\Curl();
                    $curl->download($url, $file);
                    $curl->close();
                },
                'headers' => static function (string $url, array $headers): string {
                    $curl = new \Curl\Curl();
                    $curl->setHeaders($headers);
                    $curl->get($url);

                    return (string) $curl->rawResponse;
                },
                'follow' => static function (string $url, array $headers): string {
                    $curl = new \Curl\Curl();
                    $curl->setFollowLocation(true);
                    $curl->setHeaders($headers);
                    $curl->get($url);

                    return (string) $curl->rawResponse;
                },
            ];
        },
        'rmccue/requests' => static function (): array {
            return [
                'get' => static fn (string $url): string => \WpOrg\Requests\Requests::get($url)->body,
                'post' => static fn (string $url, array $data): string => \WpOrg\Requests\Requests::post(
                    $url,
                    ['Content-Type' => 'application/json'],
                    json_encode($data, JSON_THROW_ON_ERROR),
                )->body,
                'concurrent' => static function (array $urls): int {
                    $requests = array_map(static fn (string $url): array => ['url' => $url], $urls);

                    return count(\WpOrg\Requests\Requests::request_multiple($requests));
                },
                'download' => static function (string $url, string $file): void {
                    \WpOrg\Requests\Requests::get($url, [], ['filename' => $file]);
                },
                'headers' => static fn (string $url, array $headers): string => \WpOrg\Requests\Requests::get($url, $headers)->body,
                'follow' => static fn (string $url, array $headers): string => \WpOrg\Requests\Requests::get($url, $headers)->body,
            ];
        },
        'ext-curl' => static function (): array {
            $handle = curl_init();
            $exec = static function (string $url, array $options = []) use ($handle): string {
                curl_reset($handle);
                curl_setopt_array($handle, [CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => true] + $options);

                return (string) curl_exec($handle);
            };
            $lines = static fn (array $headers): array => array_map(
                static fn (string $name, string $value): string => $name . ': ' . $value,
                array_keys($headers),
                $headers,
            );

            return [
                'get' => static fn (string $url): string => $exec($url),
                'post' => static fn (string $url, array $data): string => $exec($url, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => json_encode($data, JSON_THROW_ON_ERROR),
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                ]),
                'concurrent' => static function (array $urls): int {
                    $multi = curl_multi_init();
                    $handles = [];

                    foreach ($urls as $url) {
                        $one = curl_init($url);
                        curl_setopt($one, CURLOPT_RETURNTRANSFER, true);
                        curl_multi_add_handle($multi, $one);
                        $handles[] = $one;
                    }

                    do {
                        curl_multi_exec($multi, $running);
                        curl_multi_select($multi);
                    } while ($running > 0);

                    foreach ($handles as $one) {
                        curl_multi_remove_handle($multi, $one);
                    }

                    curl_multi_close($multi);

                    return count($handles);
                },
                'download' => static function (string $url, string $file) use ($exec): void {
                    $out = fopen($file, 'wb');
                    $exec($url, [CURLOPT_FILE => $out, CURLOPT_RETURNTRANSFER => false]);
                    fclose($out);
                },
                'headers' => static fn (string $url, array $headers): string => $exec($url, [CURLOPT_HTTPHEADER => $lines($headers)]),
                'follow' => static fn (string $url, array $headers): string => $exec($url, [
                    CURLOPT_HTTPHEADER => $lines($headers),
                    CURLOPT_FOLLOWLOCATION => true,
                ]),
            ];
        },
    ];
}

/**
 * Запустить локальный сервер и дождаться готовности порта.
 *
 * @param \Closure(int): list<string> $command команда запуска по номеру порта
 *
 * @return array{resource, string} процесс и адрес
 */
function startServer(\Closure $command): array
{
    $port = 18000 + random_int(0, 999);
    $pipes = [];
    $process = proc_open(
        $command($port),
        [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
        $pipes,
        null,
        ['PHP_CLI_SERVER_WORKERS' => '8'] + getenv(),
    );

    if (!is_resource($process)) {
        fwrite(STDERR, "Не удалось запустить сервер\n");
        exit(1);
    }

    foreach ($pipes as $pipe) {
        fclose($pipe);
    }

    for ($i = 0; $i < 100; ++$i) {
        $socket = @fsockopen('127.0.0.1', $port, timeout: 0.1);

        if (is_resource($socket)) {
            fclose($socket);

            return [$process, 'http://127.0.0.1:' . $port];
        }

        usleep(50_000);
    }

    fwrite(STDERR, "Сервер не поднялся\n");
    exit(1);
}

/**
 * Время одного прогона, мс.
 */
function timed(\Closure $operation): float
{
    $start = hrtime(true);
    $operation();

    return (hrtime(true) - $start) / 1e6;
}

/**
 * Замеры памяти в изолированном процессе: `--memory <lib> <base> <mode>`.
 */
function isolated(string $name, string $base, string $mode): int
{
    $command = sprintf(
        '%s -d memory_limit=1G %s --isolated %s %s %s',
        escapeshellarg(PHP_BINARY),
        escapeshellarg(__FILE__),
        escapeshellarg($name),
        escapeshellarg($base),
        escapeshellarg($mode),
    );

    $best = PHP_INT_MAX;

    for ($run = 0; $run < 3; ++$run) {
        $best = min($best, (int) trim((string) shell_exec($command)));
    }

    return $best;
}

$args = $argv;
$isolatedAt = array_search('--isolated', $args, true);

if ($isolatedAt !== false) {
    [$name, $base, $mode] = array_slice($args, $isolatedAt + 1, 3);
    $ops = adapters()[$name]();

    if ($mode === 'download') {
        $file = tempnam(sys_get_temp_dir(), 'cmp');

        if (function_exists('memory_reset_peak_usage')) {
            $ops['download']($base . '/big?mb=1', $file);
            gc_collect_cycles();
            memory_reset_peak_usage();
        }

        $before = memory_get_usage();
        $ops['download']($base . '/big?mb=' . DOWNLOAD_MB, $file);
        echo (int) round((memory_get_peak_usage() - $before) / 1024);
        unlink($file);
        exit(0);
    }

    for ($i = 0; $i < LEAK_WARMUP; ++$i) {
        $ops['get']($base . '/get');
    }

    gc_collect_cycles();
    $before = memory_get_usage();

    for ($i = 0; $i < LEAK_REQUESTS; ++$i) {
        $ops['get']($base . '/get');
    }

    gc_collect_cycles();
    echo max(0, (int) round((memory_get_usage() - $before) / 1024));
    exit(0);
}

[$server, $base] = startServer(
    static fn (int $port): array => [PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/../tests/Fixtures/server.php'],
);
[$delayServer, $delayBase] = startServer(
    static fn (int $port): array => [PHP_BINARY, __DIR__ . '/delay-server.php', (string) $port],
);
$localhost = str_replace('127.0.0.1', 'localhost', $base);
$factories = adapters();
$results = [];
$probes = [];
$scenarios = [];
$files = [];

foreach ($factories as $name => $factory) {
    fwrite(STDERR, "→ {$name}\n");
    $ops = $factory();

    if ($ops['get']($base . '/get') !== 'hello') {
        fwrite(STDERR, "Неверный ответ GET: {$name}\n");
        exit(1);
    }

    $payload = ['name' => 'CloudCastle', 'items' => range(1, 20)];
    $delayed = array_fill(0, CONCURRENT, $delayBase . '/delay?ms=' . DELAY_MS);

    $file = (string) tempnam(sys_get_temp_dir(), 'cmp');
    $scenarios[$name] = [
        'get' => static function () use ($ops, $base): void {
            for ($i = 0; $i < SEQUENTIAL; ++$i) {
                $ops['get']($base . '/get');
            }
        },
        'post' => static function () use ($ops, $base, $payload): void {
            for ($i = 0; $i < SEQUENTIAL; ++$i) {
                $ops['post']($base . '/echo', $payload);
            }
        },
        'concurrent' => static function () use ($ops, $delayed): void {
            if ($ops['concurrent']($delayed) !== CONCURRENT) {
                throw new RuntimeException('Не все конкурентные запросы выполнены');
            }
        },
        'download' => static function () use ($ops, $base, $file): void {
            $ops['download']($base . '/big?mb=' . DOWNLOAD_MB, $file);
        },
    ];
    $scenarios[$name]['download']();

    if (filesize($file) !== DOWNLOAD_MB * 1024 * 1024) {
        fwrite(STDERR, "Файл скачан не полностью: {$name}\n");
        exit(1);
    }

    $files[] = $file;
    $results['download_memory'][$name] = isolated($name, $base, 'download');
    $results['leak'][$name] = isolated($name, $base, 'leak');

    $probes['crlf'][$name] = (static function () use ($ops, $base): bool {
        try {
            $body = $ops['headers']($base . '/headers', ['X-Test' => "a\r\nX-Injected: yes"]);
            $received = json_decode($body, true);

            return is_array($received) && !array_key_exists('x-injected', $received);
        } catch (\Throwable) {
            return true;
        }
    })();
    $probes['redirect_auth'][$name] = (static function () use ($ops, $base, $localhost): bool {
        try {
            $body = $ops['follow'](
                $base . '/redirect-to?url=' . rawurlencode($localhost . '/headers'),
                ['Authorization' => 'Bearer probe-token'],
            );

            return str_contains($body, '{') && !str_contains($body, 'probe-token');
        } catch (\Throwable) {
            return false;
        }
    })();
    $probes['secret_in_error'][$name] = (static function () use ($ops): bool {
        try {
            $body = $ops['get']('http://user:S3cretPass@127.0.0.1:1/');

            return !str_contains($body, 'S3cretPass');
        } catch (\Throwable $e) {
            return !str_contains($e->getMessage(), 'S3cretPass');
        }
    })();
}

foreach ($scenarios as $name => $operations) {
    foreach ($operations as $operation) {
        $operation();
    }
}

for ($round = 0; $round < RUNS; ++$round) {
    fwrite(STDERR, '⏱ раунд ' . ($round + 1) . '/' . RUNS . "\n");

    foreach ($scenarios as $name => $operations) {
        foreach ($operations as $scenario => $operation) {
            $results[$scenario][$name] = min($results[$scenario][$name] ?? INF, timed($operation));
        }
    }
}

foreach (['get', 'post', 'concurrent', 'download'] as $scenario) {
    $results[$scenario] = array_map(static fn (float $best): float => round($best, 1), $results[$scenario]);
}

array_map(unlink(...), $files);

$probes['ssrf'] = array_map(static fn (): bool => false, $factories);

try {
    Client::create()->request($base . '/get')->get();
} catch (CurlException) {
    $probes['ssrf']['cloud-castle/curl'] = true;
}

foreach ([$server, $delayServer] as $process) {
    proc_terminate($process);
    proc_close($process);
}

/**
 * Автоматические метрики исходного кода пакета.
 *
 * @return array<string, int|float|string>
 */
function quality(string $package): array
{
    $installed = json_decode((string) file_get_contents(__DIR__ . '/../vendor/composer/installed.json'), true);
    $root = json_decode((string) file_get_contents(__DIR__ . '/../composer.json'), true);
    $meta = $package === 'cloud-castle/curl' ? $root : null;

    foreach ($installed['packages'] as $candidate) {
        if ($candidate['name'] === $package) {
            $meta = $candidate;
        }
    }

    $dir = $package === 'cloud-castle/curl' ? __DIR__ . '/../src' : __DIR__ . '/../vendor/' . $package;
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    $total = $strict = $classes = $final = $functions = $returnTyped = 0;

    foreach ($files as $file) {
        $path = $file->getPathname();

        if (!str_ends_with($path, '.php') || preg_match('~/(tests?|Tests?|examples?|docs?)/~', $path)) {
            continue;
        }

        $code = (string) file_get_contents($path);
        ++$total;
        $strict += (int) str_contains($code, 'declare(strict_types=1)');
        $tokens = token_get_all($code);
        $count = count($tokens);

        for ($i = 0; $i < $count; ++$i) {
            $token = $tokens[$i];

            if (!is_array($token)) {
                continue;
            }

            if ($token[0] === T_CLASS && !(is_array($tokens[$i - 1] ?? null) && $tokens[$i - 1][0] === T_DOUBLE_COLON)) {
                $prev = $i - 1;

                while ($prev > 0 && is_array($tokens[$prev]) && $tokens[$prev][0] === T_WHITESPACE) {
                    --$prev;
                }

                if (is_array($tokens[$prev]) && $tokens[$prev][0] === T_NEW) {
                    continue;
                }

                ++$classes;
                $final += (int) (is_array($tokens[$prev]) && in_array($tokens[$prev][0], [T_FINAL, T_READONLY], true));
            }

            if ($token[0] === T_FUNCTION) {
                $depth = 0;
                $j = $i;

                while (++$j < $count && $tokens[$j] !== '(') {
                    if ($tokens[$j] === '{' || $tokens[$j] === ';') {
                        continue 2;
                    }
                }

                for (; $j < $count; ++$j) {
                    $depth += $tokens[$j] === '(' ? 1 : ($tokens[$j] === ')' ? -1 : 0);

                    if ($depth === 0) {
                        break;
                    }
                }

                $name = $i + 2 < $count && is_array($tokens[$i + 2]) ? $tokens[$i + 2][1] : '';

                if (in_array(strtolower($name), ['__construct', '__destruct', '__clone'], true)) {
                    continue;
                }

                ++$functions;

                while (++$j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                }

                $returnTyped += (int) (($tokens[$j] ?? null) === ':');
            }
        }
    }

    $deps = array_filter(
        array_keys($meta['require'] ?? []),
        static fn (string $dep): bool => $dep !== 'php' && !str_starts_with($dep, 'ext-') && !str_starts_with($dep, 'lib-'),
    );
    $ownEcosystem = array_filter($deps, static fn (string $dep): bool => str_starts_with($dep, 'cloud-castle/') || str_starts_with($dep, 'psr/'));
    preg_match('~(\d+\.\d+)~', (string) ($meta['require']['php'] ?? ''), $php);

    return [
        'strict_types' => $total === 0 ? 0.0 : round(100 * $strict / $total, 1),
        'final_classes' => $classes === 0 ? 0.0 : round(100 * $final / $classes, 1),
        'return_types' => $functions === 0 ? 0.0 : round(100 * $returnTyped / $functions, 1),
        'foreign_dependencies' => count($deps) - count($ownEcosystem),
        'min_php' => $php[1] ?? '—',
    ];
}

$libraries = array_keys($factories);
$quality = [];

foreach ($libraries as $name) {
    if ($name !== 'ext-curl') {
        $quality[$name] = quality($name);
    }
}

/**
 * Возможность: подписи (ru/en) и список пакетов, где она есть «из коробки».
 *
 * @param list<string> $libs
 *
 * @return array{ru: string, en: string, libs: list<string>}
 */
function cap(string $ru, string $en, array $libs): array
{
    return ['ru' => $ru, 'en' => $en, 'libs' => $libs];
}

$all = ['cc', 'guzzle', 'symfony', 'buzz', 'phphttp', 'curlclass', 'requests', 'native'];
$alias = [
    'cc' => 'cloud-castle/curl',
    'guzzle' => 'guzzlehttp/guzzle',
    'symfony' => 'symfony/http-client',
    'buzz' => 'kriswallsmith/buzz',
    'phphttp' => 'php-http/curl-client',
    'curlclass' => 'php-curl-class/php-curl-class',
    'requests' => 'rmccue/requests',
    'native' => 'ext-curl',
];

$features = [
    cap('Текучий построитель запроса', 'Fluent request builder', ['cc']),
    cap('Клиент PSR-18', 'PSR-18 client', ['cc', 'guzzle', 'symfony', 'buzz', 'phphttp']),
    cap('Промисы / асинхронный API', 'Promises / async API', ['cc', 'guzzle', 'symfony', 'phphttp']),
    cap('Параллельные запросы (curl_multi)', 'Concurrent requests (curl_multi)', $all),
    cap('Окно конкурентности', 'Concurrency window', ['cc', 'guzzle', 'symfony', 'curlclass']),
    cap('Результаты пула по мере готовности', 'Pool results as they complete', ['cc', 'guzzle', 'symfony', 'buzz', 'curlclass']),
    cap('curl_share: общий DNS/TLS/соединения', 'curl_share: shared DNS/TLS/connections', ['cc', 'symfony', 'native']),
    cap('Middleware / декораторы клиента', 'Middleware / client decorators', ['cc', 'guzzle', 'symfony', 'buzz']),
    cap('Хуки до/после запроса', 'Before/after request hooks', ['cc', 'guzzle', 'curlclass', 'requests']),
    cap('Повтор запросов', 'Request retries', ['cc', 'guzzle', 'symfony', 'curlclass']),
    cap('Экспоненциальный backoff с джиттером', 'Exponential backoff with jitter', ['cc', 'symfony']),
    cap('Учёт Retry-After', 'Retry-After support', ['cc', 'symfony']),
    cap('Перенаправления', 'Redirects', ['cc', 'guzzle', 'symfony', 'buzz', 'curlclass', 'requests', 'native']),
    cap('История перенаправлений', 'Redirect history', ['cc', 'guzzle', 'requests']),
    cap('Хранилище cookie (RFC 6265)', 'Cookie jar (RFC 6265)', ['cc', 'guzzle', 'buzz', 'curlclass', 'requests', 'native']),
    cap('Сохранение cookie в файл', 'Persisting cookies to a file', ['cc', 'guzzle', 'curlclass', 'native']),
    cap('Формат cookies.txt (Netscape)', 'cookies.txt (Netscape) format', ['cc', 'curlclass', 'native']),
    cap('Потоковая загрузка в файл', 'Streaming download to a file', ['cc', 'guzzle', 'symfony', 'curlclass', 'requests', 'native']),
    cap('Обработчик фрагментов тела', 'Body chunk callback', ['cc', 'guzzle', 'symfony', 'requests', 'native']),
    cap('Потоковая выгрузка файла', 'Streaming file upload', ['cc', 'guzzle', 'symfony', 'curlclass', 'native']),
    cap('multipart/form-data', 'multipart/form-data', ['cc', 'guzzle', 'symfony', 'buzz', 'curlclass', 'native']),
    cap('Докачка (Range)', 'Resumable download (Range)', ['cc', 'curlclass', 'native']),
    cap('Сегментная параллельная загрузка', 'Segmented parallel download', ['cc', 'curlclass']),
    cap('Прогресс передачи', 'Transfer progress', ['cc', 'guzzle', 'symfony', 'curlclass', 'requests', 'native']),
    cap('Лимит размера ответа', 'Response size limit', ['cc', 'requests', 'native']),
    cap('HTTP/2', 'HTTP/2', ['cc', 'guzzle', 'symfony', 'buzz', 'phphttp', 'curlclass', 'native']),
    cap('HTTP/2 server push', 'HTTP/2 server push', ['cc', 'symfony', 'buzz']),
    cap('HTTP/3', 'HTTP/3', ['cc', 'native']),
    cap('HTTP-прокси', 'HTTP proxy', ['cc', 'guzzle', 'symfony', 'buzz', 'curlclass', 'requests', 'native']),
    cap('SOCKS-прокси', 'SOCKS proxy', ['cc', 'guzzle', 'symfony', 'curlclass', 'native']),
    cap('Исключения из прокси (no_proxy)', 'Proxy exclusions (no_proxy)', ['cc', 'guzzle', 'symfony', 'native']),
    cap('Ротация прокси', 'Proxy rotation', ['cc', 'curlclass']),
    cap('Ограничение частоты запросов', 'Request rate limiting', ['cc', 'symfony', 'curlclass']),
    cap('mTLS (клиентский сертификат)', 'mTLS (client certificate)', ['cc', 'guzzle', 'symfony', 'curlclass', 'native']),
    cap('Пиннинг открытого ключа', 'Public key pinning', ['cc', 'symfony', 'native']),
    cap('Защита от SSRF', 'SSRF protection', ['cc', 'symfony']),
    cap('Маскирование секретов в логах и ошибках', 'Secret redaction in logs and errors', ['cc']),
    cap('Basic-аутентификация', 'Basic authentication', ['cc', 'guzzle', 'symfony', 'buzz', 'curlclass', 'requests', 'native']),
    cap('Bearer-токен', 'Bearer token', ['cc', 'symfony', 'buzz']),
    cap('Digest-аутентификация', 'Digest authentication', ['cc', 'guzzle', 'buzz', 'curlclass', 'native']),
    cap('NTLM-аутентификация', 'NTLM authentication', ['cc', 'guzzle', 'symfony', 'native']),
    cap('WSSE-аутентификация', 'WSSE authentication', ['cc', 'buzz']),
    cap('Базовый URI', 'Base URI', ['cc', 'guzzle', 'symfony', 'requests']),
    cap('Шаблоны URI (RFC 6570)', 'URI templates (RFC 6570)', ['cc', 'symfony']),
    cap('IDN-домены (punycode)', 'IDN domains (punycode)', ['cc', 'guzzle', 'symfony', 'requests']),
    cap('Настройки по шаблону URL (скоупинг)', 'Per-URL option scoping', ['cc', 'symfony']),
    cap('HTTP-кэш (RFC 9111)', 'HTTP cache (RFC 9111)', ['cc', 'symfony']),
    cap('Server-Sent Events', 'Server-Sent Events', ['cc', 'symfony']),
    cap('Воспроизведение HAR', 'HAR replay', ['cc', 'symfony']),
    cap('Экспорт HAR', 'HAR export', ['cc']),
    cap('История запросов', 'Request history', ['cc', 'guzzle', 'symfony', 'buzz']),
    cap('Логирование PSR-3', 'PSR-3 logging', ['cc', 'guzzle', 'symfony', 'buzz']),
    cap('Тайминги (DNS/TLS/TTFB)', 'Timings (DNS/TLS/TTFB)', ['cc', 'guzzle', 'symfony', 'curlclass', 'native']),
    cap('Мок-обработчик для тестов', 'Mock handler for tests', ['cc', 'guzzle', 'symfony']),
    cap('Экспорт в команду curl', 'Export as a curl command', ['cc', 'symfony']),
    cap('Транспорт без ext-curl', 'Transport without ext-curl', ['cc', 'guzzle', 'symfony', 'buzz', 'requests']),
    cap('Распаковка gzip/deflate/br', 'gzip/deflate/br decoding', ['cc', 'guzzle', 'symfony', 'curlclass', 'requests', 'native']),
    cap('Разбор JSON-ответа', 'JSON response decoding', ['cc', 'symfony', 'curlclass', 'requests']),
    cap('Разбор XML-ответа', 'XML response decoding', ['cc', 'curlclass']),
    cap('Разбор YAML/NEON-ответа', 'YAML/NEON response decoding', ['cc']),
    cap('Исключения на 4xx/5xx', 'Exceptions on 4xx/5xx', ['cc', 'guzzle', 'symfony', 'requests']),
    cap('Проброс опций cURL', 'Raw cURL options', ['cc', 'guzzle', 'symfony', 'buzz', 'phphttp', 'curlclass', 'requests', 'native']),
    cap('Фиксация DNS (resolve)', 'DNS pinning (resolve)', ['cc', 'symfony', 'native']),
    cap('Выбор IPv4/IPv6', 'IPv4/IPv6 selection', ['cc', 'guzzle', 'native']),
    cap('Привязка к сетевому интерфейсу', 'Network interface binding', ['cc', 'symfony', 'native']),
    cap('Проверка заголовков до приёма тела', 'Header inspection before the body', ['cc', 'guzzle', 'symfony']),
    cap('Досрочное прерывание приёма', 'Early transfer abort', ['cc', 'guzzle', 'symfony']),
    cap('Минимальная версия TLS', 'Minimum TLS version', ['cc', 'guzzle', 'symfony', 'native']),
    cap('Цепочка сертификатов сервера', 'Server certificate chain', ['cc', 'symfony', 'native']),
    cap('Отладочный журнал обмена (verbose)', 'Verbose exchange log', ['cc', 'guzzle', 'curlclass', 'native']),
    cap('Таймаут простоя соединения', 'Idle (read) timeout', ['cc', 'guzzle', 'symfony']),
    cap('Управление Expect: 100-continue', 'Expect: 100-continue control', ['cc', 'guzzle', 'native']),
    cap('Ограничение скорости передачи', 'Transfer speed limit', ['cc', 'native']),
    cap('Задержка перед отправкой', 'Delay before sending', ['cc', 'guzzle']),
    cap('Неблокирующий шаг для event loop', 'Non-blocking tick for event loops', ['cc', 'guzzle', 'symfony', 'native']),
];

$security = [
    cap('Проверка TLS включена по умолчанию', 'TLS verification on by default', $all),
    cap('Блокировка SSRF по умолчанию (тест)', 'SSRF blocked by default (test)', []),
    cap('Authorization снимается при смене хоста (тест)', 'Authorization dropped on host change (test)', []),
    cap('Пароль из URL не попадает в ошибки (тест)', 'URL password kept out of errors (test)', []),
    cap('Защита от CRLF-инъекции в заголовках (тест)', 'CRLF header injection prevented (test)', []),
    cap('Лимит размера ответа по умолчанию', 'Response size limit by default', ['cc']),
    cap('Повторная проверка SSRF на каждом хопе', 'SSRF re-check on every hop', ['cc', 'symfony']),
    cap('Маскирование секретов в логах и экспорте', 'Secret redaction in logs and exports', ['cc']),
    cap('Пиннинг открытого ключа', 'Public key pinning', ['cc', 'symfony', 'native']),
];

$probeRows = ['ssrf' => 1, 'redirect_auth' => 2, 'secret_in_error' => 3, 'crlf' => 4];
$short = array_flip($alias);

foreach ($probeRows as $probe => $row) {
    foreach ($probes[$probe] as $name => $passed) {
        if ($passed) {
            $security[$row]['libs'][] = $short[$name];
        }
    }
}

$standards = [
    cap('Политика раскрытия уязвимостей (SECURITY.md)', 'Vulnerability disclosure policy (SECURITY.md)', ['cc', 'guzzle', 'symfony', 'curlclass', 'requests']),
    cap('Бюллетени безопасности Packagist/FriendsOfPHP', 'Packagist/FriendsOfPHP security advisories', ['cc', 'guzzle', 'symfony', 'buzz', 'phphttp', 'curlclass', 'requests']),
    cap('CWE-295: строгая проверка сертификата', 'CWE-295: strict certificate validation', $all),
    cap('CWE-918: защита от SSRF', 'CWE-918: SSRF protection', ['cc', 'symfony']),
    cap('CWE-113: нейтрализация CRLF в заголовках', 'CWE-113: CRLF neutralization in headers', $security[4]['libs']),
    cap('CWE-532: секреты не попадают в логи', 'CWE-532: no secrets in logs', ['cc']),
    cap('CWE-400: ограничение потребления ресурсов', 'CWE-400: resource consumption limits', ['cc', 'requests', 'native']),
    cap('CWE-200: учётные данные не уходят на чужой хост', 'CWE-200: credentials not leaked to other hosts', $security[2]['libs']),
];

$toMatrix = static function (array $section) use ($alias): array {
    $matrix = [];

    foreach ($alias as $short => $name) {
        $matrix[$name] = array_map(static fn (array $row): bool => in_array($short, $row['libs'], true), $section);
    }

    return [
        'capabilities' => array_column($section, 'ru'),
        'capabilities_en' => array_column($section, 'en'),
        'matrix' => $matrix,
    ];
};

$measure = static fn (string $ru, string $en, string $unit, array $values): array => [
    'operation' => $ru,
    'operation_en' => $en,
    'unit' => $unit,
    'results' => $values,
];

$result = [
    'package' => 'cloud-castle/curl',
    'own' => 'cloud-castle/curl',
    'generated_at' => gmdate('c'),
    'php_version' => PHP_VERSION,
    'curl_version' => curl_version()['version'],
    'competitors' => $libraries,
    'baselines' => ['ext-curl'],
    'labels' => [
        'cloud-castle/curl' => 'CloudCastle',
        'guzzlehttp/guzzle' => 'Guzzle',
        'symfony/http-client' => 'Symfony',
        'kriswallsmith/buzz' => 'Buzz',
        'php-http/curl-client' => 'php-http',
        'php-curl-class/php-curl-class' => 'php-curl-class',
        'rmccue/requests' => 'Requests',
        'ext-curl' => 'ext-curl¹',
    ],
    'features' => $toMatrix($features),
    'security' => $toMatrix($security),
    'security_standards' => $toMatrix($standards),
    'quality' => [
        'metrics' => [
            'strict_types' => ['ru' => 'Файлы с declare(strict_types=1), %', 'en' => 'Files with declare(strict_types=1), %', 'better' => 'max'],
            'final_classes' => ['ru' => 'Финальные классы, %', 'en' => 'Final classes, %', 'better' => 'max'],
            'return_types' => ['ru' => 'Методы с типом возврата, %', 'en' => 'Methods with a return type, %', 'better' => 'max'],
            'foreign_dependencies' => ['ru' => 'Сторонние runtime-зависимости', 'en' => 'Third-party runtime dependencies', 'better' => 'min'],
            'min_php' => ['ru' => 'Минимальная версия PHP', 'en' => 'Minimum PHP version', 'better' => 'none'],
        ],
        'results' => $quality,
    ],
    'measurements' => [
        'get' => $measure(
            'Последовательные GET, ' . SEQUENTIAL . ' запросов (минимум из ' . RUNS . ')',
            'Sequential GET, ' . SEQUENTIAL . ' requests (best of ' . RUNS . ')',
            'мс',
            $results['get'],
        ),
        'post' => $measure(
            'POST JSON, ' . SEQUENTIAL . ' запросов (минимум из ' . RUNS . ')',
            'POST JSON, ' . SEQUENTIAL . ' requests (best of ' . RUNS . ')',
            'мс',
            $results['post'],
        ),
        'concurrent' => $measure(
            'Параллельная пачка из ' . CONCURRENT . ' запросов, задержка сервера ' . DELAY_MS . ' мс',
            'Concurrent batch of ' . CONCURRENT . ' requests, ' . DELAY_MS . ' ms server delay',
            'мс',
            $results['concurrent'],
        ),
        'download' => $measure(
            'Загрузка файла ' . DOWNLOAD_MB . ' МБ на диск',
            'Downloading a ' . DOWNLOAD_MB . ' MB file to disk',
            'мс',
            $results['download'],
        ),
        'download_memory' => $measure(
            'Пиковая память при загрузке ' . DOWNLOAD_MB . ' МБ (изолированный процесс, после прогрева)',
            'Peak memory while downloading ' . DOWNLOAD_MB . ' MB (isolated process, after warm-up)',
            'KB',
            $results['download_memory'],
        ),
        'leak' => $measure(
            'Рост памяти за ' . LEAK_REQUESTS . ' запросов после прогрева (утечки)',
            'Memory growth over ' . LEAK_REQUESTS . ' requests after warm-up (leaks)',
            'KB',
            $results['leak'],
        ),
    ],
];

@mkdir(__DIR__ . '/../var/comparison', 0o775, true);
file_put_contents(
    __DIR__ . '/../var/comparison/results.json',
    json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n",
);

echo "Сравнение записано в var/comparison/results.json\n";
