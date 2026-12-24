<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

use Smithy\Benchmarks\Endpoint\Support\Engines;
use Smithy\Client\Endpoint\Bytecode\Evaluator;

/*
 * One measurement in a fresh process, started by `Child::run()`. It reads
 * one JSON argument and prints one JSON object.
 *
 * Modes:
 *  - dynamic-cold: build a resolver from a trait file and resolve once.
 *  - generated-cold: load a generated class file and resolve once.
 *  - footprint: opcache memory used by a generated class file, and the peak
 *    memory after creating a resolver and resolving once.
 *
 * Classes the measured code needs are loaded before the clock starts, so
 * the numbers cover compiling or loading rules, not autoloading.
 */
$root = \dirname(__DIR__, 3);
require_once $root . '/vendor/autoload.php';
require_once __DIR__ . '/Engines.php';

/** @var array<string, mixed> $args */
$args = \json_decode((string) ($argv[1] ?? ''), true, 512, JSON_THROW_ON_ERROR);
$mode = (string) $args['mode'];
$engine = (string) $args['engine'];
/** @var array<string, mixed> $params */
$params = $args['params'];

foreach ([
    Evaluator::class,
    Smithy\Client\Endpoint\Bytecode\Bytecode::class,
    Smithy\Client\Endpoint\Bytecode\Compiler\BddCompiler::class,
    Smithy\Client\Endpoint\Expr\ExprCompiler::class,
    Smithy\Client\Endpoint\Expr\ExprLowering::class,
    Smithy\Client\Endpoint\Expr\ExprRuntime::class,
    Smithy\Client\Endpoint\Expr\Expr::class,
    Smithy\Client\Endpoint\Expr\ExprType::class,
    Smithy\Client\Endpoint\Expr\ExprRuleset::class,
    Smithy\Core\Endpoint\Endpoint::class,
    Smithy\Core\Endpoint\EndpointAuthScheme::class,
] as $class) {
    \class_exists($class);
}

/**
 * Return the opcache memory in use, or null when opcache is off.
 */
$opcacheUsed = static function (): ?int {
    if (!\function_exists('opcache_get_status')) {
        return null;
    }
    $status = \opcache_get_status(false);

    return \is_array($status) ? $status['memory_usage']['used_memory'] : null;
};

/**
 * Create a resolver from a generated class file.
 *
 * @return \Closure(array<string, mixed>): mixed
 */
$loadGenerated = static function () use ($args, $engine): \Closure {
    require_once (string) $args['file'];
    $class = (string) $args['class'];

    return $engine === 'generated-bytecode'
        ? (new Evaluator($class::get()))->evaluate(...)
        : (new $class())->resolve(...);
};

/**
 * Create a resolver from a trait file.
 *
 * @return \Closure(array<string, mixed>): mixed
 */
$buildDynamic = static function () use ($args, $engine): \Closure {
    $trait = \json_decode(
        (string) \file_get_contents((string) $args['traitFile']),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    return Engines::createDynamic($engine, $trait);
};

$out = [];
if ($mode === 'dynamic-cold') {
    $trait = \json_decode(
        (string) \file_get_contents((string) $args['traitFile']),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    Engines::registry();
    $start = \hrtime(true);
    $resolve = Engines::createDynamic($engine, $trait);
    $built = \hrtime(true);
    $resolve($params);
    $out = [
        'build_ns' => $built - $start,
        'total_ns' => \hrtime(true) - $start
    ];
} elseif ($mode === 'generated-cold') {
    $start = \hrtime(true);
    $resolve = $loadGenerated();
    $resolve($params);
    $out = ['total_ns' => \hrtime(true) - $start];
} elseif ($mode === 'footprint') {
    $generated = \in_array($engine, ['generated-bytecode', 'generated-source'], true);
    $before = $opcacheUsed();
    $resolve = $generated ? $loadGenerated() : $buildDynamic();
    $after = $opcacheUsed();
    $resolve($params);
    $out = [
        'opcache_bytes' => $before === null || $after === null
            ? null
            : $after - $before,
        'peak_bytes' => \memory_get_peak_usage()
    ];
} else {
    \fwrite(STDERR, "Unknown mode: {$mode}\n");

    exit(2);
}

echo \json_encode($out, JSON_THROW_ON_ERROR), "\n";
