<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

/*
 * Measure per-request resolver cost with opcache shared across requests.
 *
 * Starts `php -S 127.0.0.1:<port>` with opcache on, drives it with one
 * request at a time, round-robin over the engines, and stops it again.
 * The server binds to 127.0.0.1 only.
 *
 *   php serve.php <dir> [requests] [port]
 */

[, $dir, $requests, $port] = $argv + [null, null, 200, 18765];
$requests = (int) $requests;
$port = (int) $port;
$models = $_SERVER['AWS_MODELS_DIR']
    ?? '/Users/obrins/Development/smithy-php/aws-models';
$engines = ['bytecode-class', 'bytecode-dyn', 'closures', 'eager', 'source',
    'split'];

$cmd = [PHP_BINARY, '-n', '-d', 'zend_extension=opcache',
    '-d', 'opcache.enable=1', '-d', 'opcache.memory_consumption=128',
    '-d', 'opcache.validate_timestamps=0', '-S', "127.0.0.1:{$port}",
    __DIR__ . '/handler.php'];
$process = proc_open(
    $cmd,
    [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'],
        2 => ['file', '/dev/null', 'w']],
    $pipes,
    null,
    ['GEN_DIR' => $dir, 'AWS_MODELS_DIR' => $models, 'PATH' => (string) getenv('PATH')]
);

function get(int $port, string $query): array
{
    $body = @file_get_contents("http://127.0.0.1:{$port}/?{$query}");
    $data = is_string($body) ? json_decode($body, true) : null;
    if (!is_array($data)) {
        throw new RuntimeException("Bad response for {$query}");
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

try {
    for ($i = 0; $i < 50; $i++) {
        try {
            get($port, 'status=1');
            break;
        } catch (RuntimeException) {
            usleep(100000);
        }
    }
    foreach ($engines as $engine) {
        for ($i = 0; $i < 10; $i++) {
            get($port, "engine={$engine}");
        }
    }
    $samples = array_fill_keys($engines, []);
    for ($i = 0; $i < $requests; $i++) {
        foreach ($engines as $engine) {
            $samples[$engine][] = get($port, "engine={$engine}");
        }
    }
    $out = [];
    foreach ($samples as $engine => $rows) {
        $out[$engine] = [];
        foreach (['create_ns', 'first_ns', 'total_ns', 'decode_ns', 'peak'] as $k) {
            // Values print in microseconds, and peak in KB.
            $out[$engine][$k] = round(median(array_column($rows, $k)) / ($k === 'peak' ? 1024 : 1000), 1);
        }
    }
    $out['status'] = get($port, 'status=1');
    echo json_encode($out, JSON_PRETTY_PRINT), "\n";
} finally {
    proc_terminate($process);
    proc_close($process);
}
