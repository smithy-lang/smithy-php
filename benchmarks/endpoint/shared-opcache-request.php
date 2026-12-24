#!/usr/bin/env php
<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

use Smithy\Benchmarks\Endpoint\Support\{Child, Engines, Models, Options, Report, Services};

require __DIR__ . '/bootstrap.php';

/*
 * smithy-php's own benchmark, not a port of a smithy-java class.
 *
 * SharedOpcacheRequestBenchmark times the work a request does when opcache
 * is shared across requests, as in PHP-FPM: build a resolver, and resolve
 * once. Fresh CLI processes do not share opcache, so this starts
 * `php -S 127.0.0.1:<port>` with opcache on and sends it one request at a
 * time. The server binds to loopback only and is stopped when the script
 * ends, even after an error.
 *
 * Cases, in nanoseconds per request (S3 only):
 *  - createResolver: build the resolver. Generated engines load their class.
 *  - firstResolve: the first resolve.
 *  - createAndResolve: both.
 *  - traitJsonDecode: decode the trait JSON, which the dynamic engines
 *    (bytecode and expr) do on every request.
 *
 * Each sample is one request, and an iteration scores the mean of
 * `--samples` requests. The warmup iterations also fill opcache.
 */
$options = Options::parse(
    'shared-opcache-request.php',
    "smithy-php's own benchmark. Per-request resolver cost with opcache shared "
        . 'across requests, through php -S on 127.0.0.1. Times in nanoseconds.'
);
$root = \dirname(__DIR__, 2);
$runner = $options->sampledRunner();
$report = new Report('SharedOpcacheRequestBenchmark', 'ns', $root);

$service = 's3';
$path = Services::PATHS[$service];
$engines = new Engines(Models::trait($path), $root);

$directory = $root . '/build/benchmarks/endpoint';
$configFile = $directory . '/request-config.json';
\file_put_contents($configFile, \json_encode([
    $service => [
        'traitFile' => Models::traitFile($path),
        'bytecodeFile' => $engines->bytecodeFile,
        'bytecodeClass' => $engines->bytecodeClass,
        'sourceFile' => $engines->sourceFile,
        'sourceClass' => $engines->sourceClass,
        'params' => Services::first($service)
    ]
], JSON_THROW_ON_ERROR));

// Find a free loopback port.
$probe = \stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
if ($probe === false) {
    \fwrite(STDERR, "Unable to find a free port: {$error}\n");

    exit(1);
}
$port = (int) \substr((string) \stream_socket_get_name($probe, false), \strlen('127.0.0.1:'));
\fclose($probe);

$command = [PHP_BINARY, ...Child::flags()];
if (!\extension_loaded('Zend OPcache')) {
    \array_push($command, '-d', 'zend_extension=opcache');
}
\array_push(
    $command,
    '-d', 'opcache.enable=1',
    '-d', 'opcache.memory_consumption=128',
    '-d', 'opcache.validate_timestamps=0',
    '-S', "127.0.0.1:{$port}",
    __DIR__ . '/support/request-handler.php'
);
$server = \proc_open(
    $command,
    [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'],
        2 => ['file', '/dev/null', 'w']],
    $pipes,
    null,
    [
        'ENDPOINT_BENCH_CONFIG' => $configFile,
        'PATH' => (string) \getenv('PATH')
    ]
);
$stop = static function () use (&$server): void {
    if (\is_resource($server)) {
        \proc_terminate($server);
        \proc_close($server);
        $server = null;
    }
};
\register_shutdown_function($stop);

/**
 * @return array<string, mixed>
 */
$get = static function (string $query) use ($port): array {
    $body = @\file_get_contents("http://127.0.0.1:{$port}/?{$query}");
    $data = \is_string($body) ? \json_decode($body, true) : null;
    if (!\is_array($data)) {
        throw new \RuntimeException("Bad response for {$query}");
    }

    return $data;
};

try {
    for ($i = 0; $i < 50; $i++) {
        try {
            $get('status=1');
            break;
        } catch (\RuntimeException) {
            \usleep(100_000);
        }
    }

    foreach ($options->engines as $engine) {
        $dynamic = \in_array($engine, ['bytecode', 'expr'], true);
        $cases = [
            'createResolver' => static fn(array $r): float => $r['create_ns'],
            'firstResolve' => static fn(array $r): float => $r['first_ns'],
            'createAndResolve' => static fn(array $r): float => $r['create_ns']
                + $r['first_ns']
        ];
        if ($dynamic) {
            $cases['traitJsonDecode'] = static fn(array $r): float => $r['decode_ns'];
        }

        foreach ($cases as $case => $pick) {
            $id = "SharedOpcacheRequestBenchmark.{$case}[service={$service},"
                . "engine={$engine}]";
            if (!$options->matches($id)) {
                continue;
            }
            $report->add(
                $id,
                $runner->run(static fn(): float => (float) $pick(
                    $get("service={$service}&engine={$engine}")
                ))
            );
        }
    }
} finally {
    $stop();
}

if ($report->isEmpty()) {
    \fwrite(STDERR, "No benchmark cases matched the filter.\n");

    exit(1);
}
$report->finish();
