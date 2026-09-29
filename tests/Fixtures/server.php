<?php

declare(strict_types=1);

// Тестовый HTTP-сервер для интеграционных тестов (запускается через `php -S`).
// Обслуживает набор эндпоинтов, покрывающих основные сценарии клиента.

$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/get') {
    header('Content-Type: text/plain');
    header('X-Method: ' . $method);
    echo 'hello';

    return;
}

if ($path === '/echo') {
    header('Content-Type: application/octet-stream');
    $raw = (string) file_get_contents('php://input');

    if ($raw === '' && ($_POST !== [] || $_FILES !== [])) {
        echo json_encode(['post' => $_POST, 'files' => array_keys($_FILES)], JSON_THROW_ON_ERROR);

        return;
    }

    echo $raw;

    return;
}

if ($path === '/headers') {
    header('Content-Type: application/json');
    $received = [];

    foreach ($_SERVER as $key => $value) {
        if (str_starts_with((string) $key, 'HTTP_')) {
            $received[strtolower(str_replace('_', '-', substr((string) $key, 5)))] = $value;
        }
    }

    echo json_encode($received, JSON_THROW_ON_ERROR);

    return;
}

if ($path === '/json') {
    header('Content-Type: application/json');
    echo '{"ok":true,"n":42}';

    return;
}

if ($path === '/redirect') {
    header('Location: /get', true, 302);

    return;
}

if ($path === '/download') {
    header('Content-Type: application/octet-stream');
    echo str_repeat('D', 4096);

    return;
}

if ($path === '/status') {
    http_response_code((int) ($_GET['code'] ?? 200));
    echo 'status';

    return;
}

if ($path === '/sized') {
    header('Content-Type: text/plain');
    header('Content-Length: 5');
    echo 'hello';

    return;
}

if ($path === '/slow') {
    header('Content-Type: text/plain');
    echo 'a';
    flush();
    sleep(2);
    echo 'b';

    return;
}

if ($path === '/delay') {
    usleep(1000 * (int) ($_GET['ms'] ?? 0));
    echo 'delayed';

    return;
}

if ($path === '/big') {
    header('Content-Type: application/octet-stream');
    $chunk = str_repeat('B', 65536);

    for ($i = 0, $n = 16 * (int) ($_GET['mb'] ?? 1); $i < $n; ++$i) {
        echo $chunk;
    }

    return;
}

if ($path === '/redirect-to') {
    header('Location: ' . ($_GET['url'] ?? '/get'), true, 302);

    return;
}

if ($path === '/set-cookie') {
    header('Set-Cookie: sid=integration; Path=/');
    echo 'cookie-set';

    return;
}

http_response_code(404);
echo 'not found';
