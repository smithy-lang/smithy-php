#!/usr/bin/env php
<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

use Smithy\Benchmarks\Endpoint\Support\{
    Child,
    Engines,
    Models,
    Options,
    Report,
    Services
};

require __DIR__ . '/bootstrap.php';

/*
 * smithy-php's own benchmark, not a port of a smithy-java class.
 *
 * ColdStartBenchmark times the first use of an engine in a fresh PHP process,
 * so nothing is compiled or cached yet. Each sample is one process, and each
 * iteration scores the mean of `--samples` processes. The classes a case
 * needs are loaded before its clock starts.
 *
 *  - dynamicBuild: build a resolver from the trait (bytecode and expr).
 *  - dynamicBuildAndFirstResolve: the same, plus the first resolve.
 *  - generatedLoadAndFirstResolve: load a generated class file and resolve
 *    once (generated-bytecode and generated-source).
 *
 * Parameter `service` is s3 or sts. Times are in nanoseconds.
 */
$options = Options::parse(
    'cold-start.php',
    "smithy-php's own benchmark. First use in a fresh process. Times in "
        . 'nanoseconds per process.'
);
$root = \dirname(__DIR__, 2);
$runner = $options->sampledRunner();
$report = new Report('ColdStartBenchmark', 'ns', $root);

foreach (Services::PATHS as $service => $path) {
    $engines = new Engines(Models::trait($path), $root);
    $params = Services::first($service);

    foreach ($options->engines as $engine) {
        $dynamic = \in_array($engine, ['bytecode', 'expr'], true);
        $base = ['engine' => $engine, 'params' => $params]
            + ($dynamic
                ? ['traitFile' => Models::traitFile($path)]
                : [
                    'file' => $engine === 'generated-bytecode'
                        ? $engines->bytecodeFile
                        : $engines->sourceFile,
                    'class' => $engine === 'generated-bytecode'
                        ? $engines->bytecodeClass
                        : $engines->sourceClass
                ]);

        $cases = $dynamic
            ? [
                'dynamicBuild' => 'build_ns',
                'dynamicBuildAndFirstResolve' => 'total_ns'
            ]
            : ['generatedLoadAndFirstResolve' => 'total_ns'];
        foreach ($cases as $case => $field) {
            $id = "ColdStartBenchmark.{$case}[service={$service},"
                . "engine={$engine}]";
            if (!$options->matches($id)) {
                continue;
            }
            $report->add(
                $id,
                $runner->run(
                    static fn(): float => (float) Child::run(
                        ['mode' => $dynamic ? 'dynamic-cold' : 'generated-cold']
                            + $base
                    )[$field]
                )
            );
        }
    }
}

if ($report->isEmpty()) {
    \fwrite(STDERR, "No benchmark cases matched the filter.\n");

    exit(1);
}
$report->finish();
