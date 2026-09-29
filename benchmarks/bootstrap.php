<?php

declare(strict_types=1);

/**
 * Автозагрузка Composer без тестовых подмен `curl_*`.
 *
 * `autoload-dev` подключает `tests/Support/native_overrides.php`, который
 * оборачивает функции cURL в пространствах имён пакета. Замеры должны идти
 * по нативным функциям, поэтому файлы автозагрузки подключаются вручную,
 * а тестовые подмены пропускаются.
 */

$composer = __DIR__ . '/../vendor/composer';

require_once $composer . '/ClassLoader.php';

$loader = new \Composer\Autoload\ClassLoader(dirname($composer));

foreach (require $composer . '/autoload_namespaces.php' as $prefix => $paths) {
    $loader->set($prefix, $paths);
}

foreach (require $composer . '/autoload_psr4.php' as $prefix => $paths) {
    $loader->setPsr4($prefix, $paths);
}

$loader->addClassMap(require $composer . '/autoload_classmap.php');
$loader->register(true);

foreach (require $composer . '/autoload_files.php' as $file) {
    if (!str_ends_with($file, '/tests/Support/native_overrides.php')) {
        require_once $file;
    }
}

return $loader;
