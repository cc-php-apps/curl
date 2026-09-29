<?php

declare(strict_types=1);

/**
 * Генератор сравнительной документации из честных результатов сравнения
 * (var/comparison/results.json, созданного benchmarks/compare.php).
 *
 * Таблицы в фиксированном порядке, у каждой строки — графа «🏆 Победитель»:
 * функциональность, безопасность, стандарты безопасности (сразу под
 * безопасностью), производительность, память и утечки, качество кода.
 *
 * Пишет:
 *   - README.md (между маркерами COMPARISON);
 *   - wiki/docs/<язык>/Comparison.md для всех шести языков;
 *   - блок сравнения в каждую wiki-страницу возможности (маркеры FEATURE-COMPARISON).
 *
 * @internal инструмент разработки
 */

/** Допуск по времени: разброс повторных прогонов на одной машине. */
const NOISE = 0.03;

$root = dirname(__DIR__);
$resultsPath = $root . '/var/comparison/results.json';

if (!is_file($resultsPath)) {
    fwrite(STDERR, "Нет var/comparison/results.json — сначала запустите benchmarks/compare.php\n");
    exit(1);
}

$data = json_decode((string) file_get_contents($resultsPath), true, 512, JSON_THROW_ON_ERROR);
$own = $data['own'];
$baselines = $data['baselines'];
$ordered = array_merge([$own], array_values(array_filter($data['competitors'], static fn (string $c): bool => $c !== $own)));
$label = static fn (string $name): string => $data['labels'][$name] ?? $name;

$languages = ['ru', 'en', 'de', 'fr', 'es', 'it'];
$flags = [
    'ru' => '🇷🇺 Русский',
    'en' => '🇬🇧 English',
    'de' => '🇩🇪 Deutsch',
    'fr' => '🇫🇷 Français',
    'es' => '🇪🇸 Español',
    'it' => '🇮🇹 Italiano',
];

/** Локализованные подписи таблиц. */
$i18n = [
    'ru' => [
        'title' => 'Сравнение с аналогами',
        'intro' => 'Все таблицы ниже **сгенерированы автоматически** (`composer docs:build`) из честных сравнительных тестов `benchmarks/compare.php`: одинаковые операции для всех библиотек через реальную сеть (локальный сервер), безопасность проверяется атакующими запросами, метрики качества вычисляются по исходному коду установленных пакетов.',
        'env' => 'Окружение: PHP %s, libcurl %s, лучший результат из нескольких прогонов.',
        'features' => '1. Функциональность',
        'security' => '2. Безопасность',
        'standards' => '2.1. Стандарты безопасности',
        'performance' => '3. Производительность',
        'memory' => '4. Память и утечки',
        'quality' => '5. Качество кода',
        'capability' => 'Возможность',
        'property' => 'Свойство',
        'standard' => 'Стандарт',
        'scenario' => 'Сценарий',
        'metric' => 'Метрика',
        'winner' => '🏆 Победитель',
        'total' => '**Всего**',
        'shared' => 'поровну: %d',
        'lower' => 'меньше — лучше',
        'higher' => 'больше — лучше',
        'noise' => 'в пределах 3%',
        'noise_note' => 'Время в пределах 3% от лучшего считается равным: это разброс между повторными прогонами на одной машине, и такие результаты делят победу.',
        'baseline' => '¹ ext-curl — нативные вызовы без полноты решения; показан для контекста и не претендует на победу.',
        'test' => '(тест) — свойство проверено атакующим запросом при каждом прогоне сравнения.',
        'feature_heading' => 'Сравнение с аналогами',
        'feature_note' => 'Фрагмент общей [таблицы сравнения](Comparison.md), сгенерирован автоматически.',
    ],
    'en' => [
        'title' => 'Comparison with alternatives',
        'intro' => 'All tables below are **generated automatically** (`composer docs:build`) from the honest comparison run `benchmarks/compare.php`: identical operations for every library over a real network (local server), security verified with attack requests, quality metrics computed from the installed packages\' source code.',
        'env' => 'Environment: PHP %s, libcurl %s, best of several runs.',
        'features' => '1. Features',
        'security' => '2. Security',
        'standards' => '2.1. Security standards',
        'performance' => '3. Performance',
        'memory' => '4. Memory and leaks',
        'quality' => '5. Code quality',
        'capability' => 'Capability',
        'property' => 'Property',
        'standard' => 'Standard',
        'scenario' => 'Scenario',
        'metric' => 'Metric',
        'winner' => '🏆 Winner',
        'total' => '**Total**',
        'shared' => 'tie: %d',
        'lower' => 'lower is better',
        'higher' => 'higher is better',
        'noise' => 'within 3%',
        'noise_note' => 'Timings within 3% of the best count as equal: that is the spread between repeated runs on the same machine, so such results share the win.',
        'baseline' => '¹ ext-curl — raw native calls without a complete solution; shown for context, not competing for the win.',
        'test' => '(test) — verified with an attack request on every comparison run.',
        'feature_heading' => 'Comparison with alternatives',
        'feature_note' => 'Excerpt of the full [comparison table](Comparison.md), generated automatically.',
    ],
    'de' => [
        'title' => 'Vergleich mit Alternativen',
        'intro' => 'Alle Tabellen unten werden **automatisch erzeugt** (`composer docs:build`) aus dem ehrlichen Vergleichslauf `benchmarks/compare.php`: identische Operationen für alle Bibliotheken über ein echtes Netzwerk (lokaler Server), Sicherheit per Angriffsanfragen geprüft, Qualitätsmetriken aus dem Quellcode der installierten Pakete berechnet.',
        'env' => 'Umgebung: PHP %s, libcurl %s, bestes Ergebnis mehrerer Läufe.',
        'features' => '1. Funktionen',
        'security' => '2. Sicherheit',
        'standards' => '2.1. Sicherheitsstandards',
        'performance' => '3. Leistung',
        'memory' => '4. Speicher und Lecks',
        'quality' => '5. Codequalität',
        'capability' => 'Funktion',
        'property' => 'Eigenschaft',
        'standard' => 'Standard',
        'scenario' => 'Szenario',
        'metric' => 'Metrik',
        'winner' => '🏆 Sieger',
        'total' => '**Gesamt**',
        'shared' => 'Gleichstand: %d',
        'lower' => 'weniger ist besser',
        'higher' => 'mehr ist besser',
        'noise' => 'innerhalb von 3 %',
        'noise_note' => 'Zeiten innerhalb von 3 % des besten Werts gelten als gleich: Das ist die Streuung wiederholter Läufe auf derselben Maschine, solche Ergebnisse teilen sich den Sieg.',
        'baseline' => '¹ ext-curl — native Aufrufe ohne vollständige Lösung; nur zum Vergleich, nicht in der Wertung.',
        'test' => '(Test) — bei jedem Vergleichslauf mit einer Angriffsanfrage geprüft.',
        'feature_heading' => 'Vergleich mit Alternativen',
        'feature_note' => 'Auszug aus der vollständigen [Vergleichstabelle](Comparison.md), automatisch erzeugt.',
    ],
    'fr' => [
        'title' => 'Comparaison avec les alternatives',
        'intro' => 'Tous les tableaux ci-dessous sont **générés automatiquement** (`composer docs:build`) à partir de la comparaison honnête `benchmarks/compare.php` : opérations identiques pour chaque bibliothèque sur un vrai réseau (serveur local), sécurité vérifiée par des requêtes d\'attaque, métriques de qualité calculées sur le code source des paquets installés.',
        'env' => 'Environnement : PHP %s, libcurl %s, meilleur de plusieurs passes.',
        'features' => '1. Fonctionnalités',
        'security' => '2. Sécurité',
        'standards' => '2.1. Normes de sécurité',
        'performance' => '3. Performances',
        'memory' => '4. Mémoire et fuites',
        'quality' => '5. Qualité du code',
        'capability' => 'Fonctionnalité',
        'property' => 'Propriété',
        'standard' => 'Norme',
        'scenario' => 'Scénario',
        'metric' => 'Métrique',
        'winner' => '🏆 Gagnant',
        'total' => '**Total**',
        'shared' => 'égalité : %d',
        'lower' => 'plus bas = mieux',
        'higher' => 'plus haut = mieux',
        'noise' => 'à 3 % près',
        'noise_note' => 'Les temps à moins de 3 % du meilleur sont considérés comme égaux : c\'est la dispersion entre exécutions répétées sur la même machine, ces résultats partagent la victoire.',
        'baseline' => '¹ ext-curl — appels natifs sans solution complète ; affiché pour contexte, hors compétition.',
        'test' => '(test) — vérifié par une requête d\'attaque à chaque comparaison.',
        'feature_heading' => 'Comparaison avec les alternatives',
        'feature_note' => 'Extrait du [tableau de comparaison](Comparison.md) complet, généré automatiquement.',
    ],
    'es' => [
        'title' => 'Comparación con alternativas',
        'intro' => 'Todas las tablas siguientes se **generan automáticamente** (`composer docs:build`) a partir de la comparación honesta `benchmarks/compare.php`: operaciones idénticas para cada biblioteca a través de una red real (servidor local), seguridad verificada con peticiones de ataque, métricas de calidad calculadas sobre el código fuente de los paquetes instalados.',
        'env' => 'Entorno: PHP %s, libcurl %s, mejor de varias ejecuciones.',
        'features' => '1. Funcionalidad',
        'security' => '2. Seguridad',
        'standards' => '2.1. Estándares de seguridad',
        'performance' => '3. Rendimiento',
        'memory' => '4. Memoria y fugas',
        'quality' => '5. Calidad del código',
        'capability' => 'Capacidad',
        'property' => 'Propiedad',
        'standard' => 'Estándar',
        'scenario' => 'Escenario',
        'metric' => 'Métrica',
        'winner' => '🏆 Ganador',
        'total' => '**Total**',
        'shared' => 'empate: %d',
        'lower' => 'menos es mejor',
        'higher' => 'más es mejor',
        'noise' => 'dentro del 3 %',
        'noise_note' => 'Los tiempos dentro del 3 % del mejor se consideran iguales: es la dispersión entre ejecuciones repetidas en la misma máquina, y esos resultados comparten la victoria.',
        'baseline' => '¹ ext-curl — llamadas nativas sin solución completa; se muestra como contexto, fuera de competición.',
        'test' => '(prueba) — verificado con una petición de ataque en cada comparación.',
        'feature_heading' => 'Comparación con alternativas',
        'feature_note' => 'Extracto de la [tabla de comparación](Comparison.md) completa, generado automáticamente.',
    ],
    'it' => [
        'title' => 'Confronto con le alternative',
        'intro' => 'Tutte le tabelle seguenti sono **generate automaticamente** (`composer docs:build`) dal confronto onesto `benchmarks/compare.php`: operazioni identiche per ogni libreria su una rete reale (server locale), sicurezza verificata con richieste di attacco, metriche di qualità calcolate sul codice sorgente dei pacchetti installati.',
        'env' => 'Ambiente: PHP %s, libcurl %s, migliore di più esecuzioni.',
        'features' => '1. Funzionalità',
        'security' => '2. Sicurezza',
        'standards' => '2.1. Standard di sicurezza',
        'performance' => '3. Prestazioni',
        'memory' => '4. Memoria e perdite',
        'quality' => '5. Qualità del codice',
        'capability' => 'Funzionalità',
        'property' => 'Proprietà',
        'standard' => 'Standard',
        'scenario' => 'Scenario',
        'metric' => 'Metrica',
        'winner' => '🏆 Vincitore',
        'total' => '**Totale**',
        'shared' => 'pari: %d',
        'lower' => 'meno è meglio',
        'higher' => 'più è meglio',
        'noise' => 'entro il 3%',
        'noise_note' => 'I tempi entro il 3% del migliore sono considerati pari: è la dispersione tra esecuzioni ripetute sulla stessa macchina, e tali risultati condividono la vittoria.',
        'baseline' => '¹ ext-curl — chiamate native senza una soluzione completa; mostrato come riferimento, fuori gara.',
        'test' => '(test) — verificato con una richiesta di attacco a ogni confronto.',
        'feature_heading' => 'Confronto con le alternative',
        'feature_note' => 'Estratto della [tabella di confronto](Comparison.md) completa, generato automaticamente.',
    ],
];

/**
 * Ячейка «Победитель» для строки матрицы.
 *
 * @param list<string> $holders пакеты, у которых есть возможность
 */
$matrixWinner = static function (array $holders, array $t) use ($label, $baselines): string {
    $contenders = array_values(array_filter($holders, static fn (string $c): bool => !in_array($c, $baselines, true)));

    return match (count($contenders)) {
        0 => '—',
        1 => '**' . $label($contenders[0]) . '**',
        default => sprintf($t['shared'], count($contenders)),
    };
};

/**
 * Таблица матрицы (возможности/безопасность/стандарты) с графой победителя и итогом.
 *
 * @param array{capabilities: list<string>, capabilities_en: list<string>, matrix: array<string, list<bool>>} $section
 * @param list<int>|null $rows индексы строк (null — все)
 */
$renderMatrix = static function (string $lang, string $title, array $section, ?array $rows = null) use ($ordered, $label, $i18n, $matrixWinner, $baselines): string {
    $t = $i18n[$lang];
    $names = $lang === 'ru' ? $section['capabilities'] : $section['capabilities_en'];
    $rows ??= array_keys($names);
    $out = '| ' . $title . ' | ' . implode(' | ', array_map($label, $ordered)) . ' | ' . $t['winner'] . " |\n";
    $out .= '|---|' . str_repeat(':---:|', count($ordered)) . "---|\n";

    foreach ($rows as $index) {
        $holders = array_values(array_filter($ordered, static fn (string $c): bool => $section['matrix'][$c][$index] ?? false));
        $cells = array_map(static fn (string $c): string => in_array($c, $holders, true) ? '✅' : '❌', $ordered);
        $out .= '| ' . $names[$index] . ' | ' . implode(' | ', $cells) . ' | ' . $matrixWinner($holders, $t) . " |\n";
    }

    $totals = [];

    foreach ($ordered as $c) {
        $totals[$c] = count(array_filter(array_map(static fn (int $i): bool => $section['matrix'][$c][$i] ?? false, $rows)));
    }

    $ranked = array_diff_key($totals, array_flip($baselines));
    $max = max($ranked);
    $leaders = array_keys(array_filter($ranked, static fn (int $v): bool => $v === $max));
    $cells = array_map(
        static fn (string $c): string => in_array($c, $leaders, true) ? '**' . $totals[$c] . '/' . count($rows) . '**' : $totals[$c] . '/' . count($rows),
        $ordered,
    );
    $winner = count($leaders) === 1 ? '🏆 **' . $label($leaders[0]) . '**' : sprintf($t['shared'], count($leaders));

    return $out . '| ' . $t['total'] . ' | ' . implode(' | ', $cells) . ' | ' . $winner . " |\n";
};

$format = static fn (int|float $value): string => is_float($value) && floor($value) !== $value
    ? number_format($value, 1, '.', ' ')
    : number_format($value, 0, '.', ' ');

/**
 * Таблица измерений: строки — сценарии, столбцы — библиотеки, победитель — лучший среди библиотек.
 *
 * @param list<string> $keys ключи измерений
 */
$renderMeasures = static function (string $lang, array $keys) use ($data, $ordered, $label, $i18n, $baselines, $format): string {
    $t = $i18n[$lang];
    $out = '| ' . $t['scenario'] . ' | ' . implode(' | ', array_map($label, $ordered)) . ' | ' . $t['winner'] . " |\n";
    $out .= '|---|' . str_repeat('---:|', count($ordered)) . "---|\n";

    foreach ($keys as $key) {
        $measure = $data['measurements'][$key];
        $results = $measure['results'];
        $ranked = array_diff_key($results, array_flip($baselines));
        $best = min($ranked);
        $timed = $measure['unit'] === 'мс';
        $limit = $timed ? $best * (1 + NOISE) : $best;
        $leaders = array_keys(array_filter($ranked, static fn (int|float $v): bool => $v <= $limit));
        $cells = array_map(
            static fn (string $c): string => in_array($c, $leaders, true) ? '**' . $format($results[$c]) . '**' : $format($results[$c]),
            $ordered,
        );
        $unit = $lang === 'ru' ? $measure['unit'] : strtr($measure['unit'], ['мс' => 'ms']);
        $name = ($lang === 'ru' ? $measure['operation'] : $measure['operation_en']) . ', ' . $unit;
        $winner = match (true) {
            count($leaders) === 1 => '🏆 **' . $label($leaders[0]) . '**',
            $timed => '🏆 ' . implode(', ', array_map(static fn (string $c): string => '**' . $label($c) . '**', $leaders))
                . ' (' . $t['noise'] . ')',
            default => sprintf($t['shared'], count($leaders)),
        };
        $out .= '| ' . $name . ' | ' . implode(' | ', $cells) . ' | ' . $winner . " |\n";
    }

    return $out;
};

/**
 * Таблица метрик качества кода.
 */
$renderQuality = static function (string $lang) use ($data, $ordered, $label, $i18n, $format): string {
    $t = $i18n[$lang];
    $results = $data['quality']['results'];
    $libraries = array_values(array_filter($ordered, static fn (string $c): bool => isset($results[$c])));
    $out = '| ' . $t['metric'] . ' | ' . implode(' | ', array_map($label, $libraries)) . ' | ' . $t['winner'] . " |\n";
    $out .= '|---|' . str_repeat(':---:|', count($libraries)) . "---|\n";

    foreach ($data['quality']['metrics'] as $key => $metric) {
        $values = array_map(static fn (string $c): int|float|string => $results[$c][$key], $libraries);
        $byLib = array_combine($libraries, $values);
        $leaders = [];

        if ($metric['better'] !== 'none') {
            $target = $metric['better'] === 'max' ? max($byLib) : min($byLib);
            $leaders = array_keys(array_filter($byLib, static fn (int|float|string $v): bool => $v === $target));
        }

        $cells = array_map(static function (string $c) use ($byLib, $leaders, $format): string {
            $text = is_string($byLib[$c]) ? $byLib[$c] : $format($byLib[$c]);

            return in_array($c, $leaders, true) ? '**' . $text . '**' : $text;
        }, $libraries);
        $hint = match ($metric['better']) {
            'max' => ' (' . $t['higher'] . ')',
            'min' => ' (' . $t['lower'] . ')',
            default => '',
        };
        $winner = match (true) {
            $leaders === [] => '—',
            count($leaders) === 1 => '🏆 **' . $label($leaders[0]) . '**',
            default => sprintf($t['shared'], count($leaders)),
        };
        $out .= '| ' . ($lang === 'ru' ? $metric['ru'] : $metric['en']) . $hint . ' | ' . implode(' | ', $cells) . ' | ' . $winner . " |\n";
    }

    return $out;
};

/**
 * Полный блок сравнения на языке.
 */
$renderBlock = static function (string $lang, string $level = '###') use ($data, $i18n, $renderMatrix, $renderMeasures, $renderQuality): string {
    $t = $i18n[$lang];

    return $t['intro'] . "\n\n"
        . '_' . sprintf($t['env'], $data['php_version'], $data['curl_version']) . "_\n\n"
        . $level . ' ' . $t['features'] . "\n\n"
        . $renderMatrix($lang, $t['capability'], $data['features']) . "\n"
        . $level . ' ' . $t['security'] . "\n\n"
        . $renderMatrix($lang, $t['property'], $data['security']) . "\n"
        . $t['test'] . "\n\n"
        . $level . ' ' . $t['standards'] . "\n\n"
        . $renderMatrix($lang, $t['standard'], $data['security_standards']) . "\n"
        . $level . ' ' . $t['performance'] . "\n\n"
        . $renderMeasures($lang, ['get', 'post', 'concurrent', 'download']) . "\n"
        . $t['noise_note'] . "\n\n"
        . $level . ' ' . $t['memory'] . "\n\n"
        . $renderMeasures($lang, ['download_memory', 'leak']) . "\n"
        . $level . ' ' . $t['quality'] . "\n\n"
        . $renderQuality($lang) . "\n"
        . $t['baseline'] . "\n";
};

/**
 * Заменить содержимое между маркерами (или дописать секцию, если маркеров нет).
 */
$inject = static function (string $content, string $start, string $end, string $block, string $heading): string {
    if (str_contains($content, $start) && str_contains($content, $end)) {
        $pattern = '/' . preg_quote($start, '/') . '.*?' . preg_quote($end, '/') . '/s';

        return preg_replace_callback($pattern, static fn (): string => $start . "\n\n" . $block . "\n" . $end, $content) ?? $content;
    }

    $section = $heading . "\n\n" . $start . "\n\n" . $block . "\n" . $end . "\n";
    $lines = explode("\n", rtrim($content));
    $last = end($lines);

    if (is_string($last) && str_contains($last, '🇷🇺')) {
        array_pop($lines);

        while (end($lines) === '' || end($lines) === '---') {
            array_pop($lines);
        }

        return implode("\n", $lines) . "\n\n" . $section . "\n---\n\n" . $last . "\n";
    }

    return rtrim($content) . "\n\n" . $section;
};

// 1. README.
$readmePath = $root . '/README.md';
$readme = (string) file_get_contents($readmePath);
$readme = $inject($readme, '<!-- COMPARISON:START -->', '<!-- COMPARISON:END -->', $renderBlock('ru'), '## Сравнение с аналогами');
file_put_contents($readmePath, $readme);
echo "README.md обновлён\n";

foreach (array_diff($languages, ['ru']) as $lang) {
    $path = $root . '/docs/' . $lang . '/README.md';

    if (is_file($path)) {
        $content = $inject(
            (string) file_get_contents($path),
            '<!-- COMPARISON:START -->',
            '<!-- COMPARISON:END -->',
            $renderBlock($lang),
            '## ' . $i18n[$lang]['title'],
        );
        file_put_contents($path, $content);
        echo "docs/{$lang}/README.md обновлён\n";
    }
}

// 2. Wiki: Comparison.md на всех языках.
$switcher = static function (string $lang, string $page) use ($languages, $flags): string {
    return implode(' · ', array_map(
        static fn (string $l): string => $l === $lang ? '**' . $flags[$l] . '**' : '[' . $flags[$l] . '](../' . $l . '/' . $page . ')',
        $languages,
    ));
};

foreach ($languages as $lang) {
    $dir = $root . '/wiki/docs/' . $lang;

    if (!is_dir($dir)) {
        continue;
    }

    $nav = $switcher($lang, 'Comparison.md');
    file_put_contents(
        $dir . '/Comparison.md',
        $nav . "\n\n# " . $i18n[$lang]['title'] . "\n\n" . $renderBlock($lang, '##') . "\n---\n\n" . $nav . "\n",
    );
    echo "wiki/docs/{$lang}/Comparison.md обновлён\n";
}

// 3. Wiki: фрагменты сравнения на страницах возможностей.
$features = [
    'Fluent-API' => ['Fluent request builder', 'Base URI', 'URI templates (RFC 6570)', 'IDN domains (punycode)', 'Exceptions on 4xx/5xx', 'Raw cURL options', 'Delay before sending'],
    'Pool' => ['Concurrent requests (curl_multi)', 'Concurrency window', 'Pool results as they complete', 'Promises / async API', 'HTTP/2 server push', 'Non-blocking tick for event loops'],
    'Share' => ['curl_share: shared DNS/TLS/connections', 'DNS pinning (resolve)', 'IPv4/IPv6 selection', 'Network interface binding'],
    'Cookies' => ['Cookie jar (RFC 6265)', 'Persisting cookies to a file', 'cookies.txt (Netscape) format'],
    'Streaming' => ['Streaming download to a file', 'Body chunk callback', 'Resumable download (Range)', 'Segmented parallel download', 'Transfer progress', 'Response size limit', 'Server-Sent Events', 'Header inspection before the body', 'Early transfer abort'],
    'Uploads' => ['Streaming file upload', 'multipart/form-data', 'Transfer progress', 'Expect: 100-continue control'],
    'Parsing' => ['JSON response decoding', 'XML response decoding', 'YAML/NEON response decoding', 'gzip/deflate/br decoding'],
    'Performance' => ['HTTP/2', 'HTTP/3', 'curl_share: shared DNS/TLS/connections', 'Timings (DNS/TLS/TTFB)', 'Concurrency window', 'Transfer speed limit', 'Idle (read) timeout'],
    'Retries' => ['Request retries', 'Exponential backoff with jitter', 'Retry-After support'],
    'Redirects' => ['Redirects', 'Redirect history'],
    'Ssrf' => ['SSRF protection', 'DNS pinning (resolve)'],
    'Security' => ['mTLS (client certificate)', 'Public key pinning', 'SSRF protection', 'Secret redaction in logs and errors', 'Response size limit', 'Minimum TLS version', 'Server certificate chain'],
    'Testing-tools' => ['Mock handler for tests', 'HAR replay', 'HAR export', 'Request history', 'Export as a curl command', 'Verbose exchange log'],
    'Psr18' => ['PSR-18 client', 'Promises / async API'],
    'Promises' => ['Promises / async API', 'Concurrent requests (curl_multi)', 'Pool results as they complete'],
    'Uri' => ['Base URI', 'URI templates (RFC 6570)', 'IDN domains (punycode)'],
    'Middleware' => ['Middleware / client decorators', 'Before/after request hooks', 'PSR-3 logging', 'Request history'],
    'Cache' => ['HTTP cache (RFC 9111)'],
    'Proxy' => ['HTTP proxy', 'SOCKS proxy', 'Proxy exclusions (no_proxy)', 'Proxy rotation'],
    'Rate-limit' => ['Request rate limiting', 'Retry-After support'],
    'Auth' => ['Basic authentication', 'Bearer token', 'Digest authentication', 'NTLM authentication', 'WSSE authentication'],
    'Scoping' => ['Per-URL option scoping', 'Base URI'],
    'Sse' => ['Server-Sent Events'],
    'Har' => ['HAR replay', 'HAR export'],
    'Stream-transport' => ['Transport without ext-curl'],
    'Segmented-download' => ['Segmented parallel download', 'Resumable download (Range)'],
    'Server-push' => ['HTTP/2 server push', 'HTTP/2'],
    'Logging' => ['PSR-3 logging', 'Secret redaction in logs and errors', 'Timings (DNS/TLS/TTFB)'],
];
$capabilityIndex = array_flip($data['features']['capabilities_en']);

foreach ($features as $page => $capabilities) {
    $rows = array_map(static function (string $name) use ($capabilityIndex, $page): int {
        if (!isset($capabilityIndex[$name])) {
            fwrite(STDERR, "Неизвестная возможность «{$name}» для страницы {$page}\n");
            exit(1);
        }

        return $capabilityIndex[$name];
    }, $capabilities);

    foreach ($languages as $lang) {
        $path = $root . '/wiki/docs/' . $lang . '/Feature-' . $page . '.md';

        if (!is_file($path)) {
            continue;
        }

        $t = $i18n[$lang];
        $block = '_' . $t['feature_note'] . "_\n\n" . $renderMatrix($lang, $t['capability'], $data['features'], $rows);
        $content = $inject(
            (string) file_get_contents($path),
            '<!-- FEATURE-COMPARISON:START -->',
            '<!-- FEATURE-COMPARISON:END -->',
            $block,
            '## ' . $t['feature_heading'],
        );
        file_put_contents($path, $content);
    }
}

echo "Фрагменты сравнения на страницах возможностей обновлены\n";
