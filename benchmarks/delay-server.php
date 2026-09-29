<?php

declare(strict_types=1);

/**
 * Неблокирующий HTTP/1.1-сервер для замера конкурентности: `GET /delay?ms=N`
 * отвечает «delayed» ровно через N мс, обслуживая все соединения одновременно
 * (цикл `stream_select` с таймерами) и поддерживая keep-alive.
 *
 * В отличие от `php -S`, не упирается в число воркеров и не вносит шум
 * планировщика — время сценария определяется только задержкой и накладными
 * расходами клиента.
 *
 * Запуск: php benchmarks/delay-server.php <порт>
 *
 * @internal инструмент разработки
 */

$port = (int) ($argv[1] ?? 0);
$server = stream_socket_server('tcp://127.0.0.1:' . $port, $errno, $error);

if ($server === false) {
    fwrite(STDERR, "Не удалось открыть порт: {$error}\n");
    exit(1);
}

stream_set_blocking($server, false);

/** @var array<int, resource> $clients */
$clients = [];
/** @var array<int, string> $buffers */
$buffers = [];
/** @var array<int, list<float>> $due моменты отправки ответов по соединению */
$due = [];

while (true) {
    $now = hrtime(true) / 1e9;
    $wait = 0.5;

    foreach ($due as $id => $moments) {
        while ($moments !== [] && $moments[0] <= $now) {
            array_shift($moments);
            @fwrite($clients[$id], "HTTP/1.1 200 OK\r\nContent-Type: text/plain\r\nContent-Length: 7\r\n\r\ndelayed");
        }

        $due[$id] = $moments;

        if ($moments !== []) {
            $wait = min($wait, $moments[0] - $now);
        }
    }

    $read = array_values($clients);
    $read[] = $server;
    $write = $except = null;
    $seconds = (int) $wait;

    if (@stream_select($read, $write, $except, $seconds, (int) (($wait - $seconds) * 1e6)) === false) {
        continue;
    }

    foreach ($read as $stream) {
        if ($stream === $server) {
            $client = @stream_socket_accept($server, 0);

            if ($client !== false) {
                stream_set_blocking($client, false);
                $id = (int) $client;
                $clients[$id] = $client;
                $buffers[$id] = '';
                $due[$id] = [];
            }

            continue;
        }

        $id = (int) $stream;
        $chunk = @fread($stream, 65536);

        if ($chunk === '' || $chunk === false) {
            if (feof($stream)) {
                fclose($stream);
                unset($clients[$id], $buffers[$id], $due[$id]);
            }

            continue;
        }

        $buffers[$id] .= $chunk;

        while (($end = strpos($buffers[$id], "\r\n\r\n")) !== false) {
            $head = substr($buffers[$id], 0, $end);
            $buffers[$id] = substr($buffers[$id], $end + 4);
            preg_match('~ms=(\d+)~', $head, $match);
            $due[$id][] = hrtime(true) / 1e9 + ((int) ($match[1] ?? 0)) / 1000;
        }
    }
}
