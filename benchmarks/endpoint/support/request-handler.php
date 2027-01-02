<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

use Smithy\Benchmarks\Endpoint\Support\Engines;
use Smithy\Client\Endpoint\Bytecode\Evaluator;

/*
 * Router script for `php -S`, started by shared-opcache-request.php.
 *
 * Each request builds one resolver on an engine and resolves once, the way a
 * request does in a PHP process whose opcache is shared across requests. It
 * returns the timings as JSON:
 *
 *   /?engine=bytecode|expr|generated-bytecode|generated-source&service=s3
 *   /?status=1    opcache memory in use
 *
 * The files, classes and parameters come from the JSON file named by the
 * ENDPOINT_BENCH_CONFIG environment variable.
 */
require_once \dirname(__DIR__, 3) . '/vendor/autoload.php';
require_once __DIR__ . '/Engines.php';

\header('Content-Type: application/json');

if (isset($_GET['status'])) {
    $status = \opcache_get_status(false);
    echo \json_encode([
        'opcache_bytes' => \is_array($status)
            ? $status['memory_usage']['used_memory']
            : null
    ]);

    return;
}

$config = \json_decode(
    (string) \file_get_contents((string) \getenv('ENDPOINT_BENCH_CONFIG')),
    true,
    512,
    JSON_THROW_ON_ERROR
);
$engine = (string) ($_GET['engine'] ?? '');
$service = $config[(string) ($_GET['service'] ?? '')] ?? null;
if ($service === null || !\in_array($engine, Engines::ALL, true)) {
    \http_response_code(400);
    echo '{}';

    return;
}

$decode = 0;
$trait = [];
if ($engine === 'bytecode' || $engine === 'expr') {
    $start = \hrtime(true);
    $trait = \json_decode(
        (string) \file_get_contents($service['traitFile']),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    $decode = \hrtime(true) - $start;
}

$start = \hrtime(true);
if ($engine === 'bytecode' || $engine === 'expr') {
    $resolve = Engines::createDynamic($engine, $trait);
} elseif ($engine === 'generated-bytecode') {
    require_once $service['bytecodeFile'];
    $class = $service['bytecodeClass'];
    $resolve = (new Evaluator($class::get()))->evaluate(...);
} else {
    require_once $service['sourceFile'];
    $class = $service['sourceClass'];
    $resolve = (new $class())->resolve(...);
}
$created = \hrtime(true);
$resolve($service['params']);
$done = \hrtime(true);

echo \json_encode([
    'create_ns' => $created - $start,
    'first_ns' => $done - $created,
    'decode_ns' => $decode
]);
