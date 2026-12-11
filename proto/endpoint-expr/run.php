<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

/*
 * Run the endpoint benchmarks and print median results as JSON.
 *
 *   php run.php <dir> [coldRuns] [warmRuns] [iterations]
 */

[, $dir, $coldRuns, $warmRuns, $iterations] = $argv + [null, null, 15, 5, 100000];
$bench = __DIR__ . '/bench.php';
$cache = $dir . '/opcache-files';
@mkdir($cache, 0777, true);
$configs = [
    'opcache-off' => [],
    'opcache-on' => ['-d', 'zend_extension=opcache', '-d', 'opcache.enable_cli=1'],
    'opcache-file-cache' => ['-d', 'zend_extension=opcache', '-d',
        'opcache.enable_cli=1', '-d', "opcache.file_cache={$cache}"],
    'opcache-jit' => ['-d', 'zend_extension=opcache', '-d',
        'opcache.enable_cli=1', '-d', 'opcache.jit=tracing',
        '-d', 'opcache.jit_buffer_size=64M']
];

function run(array $flags, array $args): array
{
    $cmd = array_merge([PHP_BINARY, '-n'], $flags, [$GLOBALS['bench']], $args);
    $line = shell_exec(implode(' ', array_map('escapeshellarg', $cmd)) . ' 2>&1');
    $data = json_decode((string) $line, true);
    if (!is_array($data)) {
        throw new RuntimeException("Bad output: {$line}");
    }

    return $data;
}

function median(array $values): float
{
    sort($values);
    $n = count($values);

    return $n % 2 ? $values[intdiv($n, 2)]
        : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
}

$results = [];
foreach (['s3', 'sts'] as $service) {
    foreach ($configs as $name => $flags) {
        if ($name === 'opcache-file-cache') {
            // Prime the file cache with one run of each generated file.
            run($flags, ['gen-cold', 'bytecode', $service, $dir]);
            run($flags, ['gen-cold', 'source', $service, $dir]);
        }
        $plan = [
            ['dyn-cold', 'bytecode', $coldRuns],
            ['dyn-cold', 'closures', $coldRuns],
            ['gen-cold', 'bytecode', $coldRuns],
            ['gen-cold', 'source', $coldRuns],
            ['warm', 'bytecode', $warmRuns],
            ['warm', 'closures', $warmRuns],
            ['warm', 'source', $warmRuns]
        ];
        foreach ($plan as [$mode, $engine, $runs]) {
            if ($name === 'opcache-jit' && $mode !== 'warm') {
                continue;
            }
            $samples = [];
            for ($i = 0; $i < $runs; $i++) {
                $samples[] = run(
                    $flags,
                    [$mode, $engine, $service, $dir, (string) $iterations]
                );
            }
            $row = ['median_us' => round(median(array_column($samples, 'ns')) / 1000, 1),
                'peak_kb' => round(median(array_column($samples, 'peak')) / 1024)];
            if ($mode === 'warm') {
                $row['ns_per_call'] = round(
                    median(array_column($samples, 'ns_per_call')),
                    1
                );
            }
            if (isset($samples[0]['ns_build'])) {
                $row['build_us'] = round(
                    median(array_column($samples, 'ns_build')) / 1000,
                    1
                );
            }
            if (isset($samples[0]['opcache_delta'])) {
                $row['opcache_delta_kb'] = round(
                    median(array_column($samples, 'opcache_delta')) / 1024,
                    1
                );
            }
            $results["{$service}/{$name}/{$mode}/{$engine}"] = $row;
        }
    }
}
echo json_encode($results, JSON_PRETTY_PRINT), "\n";
