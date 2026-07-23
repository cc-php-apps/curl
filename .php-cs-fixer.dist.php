<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->exclude(['Fixtures']);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setCacheFile(__DIR__ . '/var/cache/.php-cs-fixer.cache')
    ->setRules([
        '@PSR12' => true,
        'declare_strict_types' => true,
        'strict_param' => true,
        'array_syntax' => ['syntax' => 'short'],
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_quote' => true,
        'trailing_comma_in_multiline' => true,
        // Пустая строка между присваиванием и следующей конструкцией языка (стандарт проекта)
        'blank_line_before_statement' => [
            'statements' => ['if', 'for', 'foreach', 'while', 'do', 'switch', 'try', 'return', 'throw', 'continue', 'break', 'yield'],
        ],
    ])
    ->setFinder($finder);
