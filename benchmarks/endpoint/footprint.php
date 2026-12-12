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
 * FootprintBenchmark measures size, in bytes:
 *
 *  - generatedFileSize: the generated class file, for generated-bytecode
 *    and generated-source.
 *  - opcacheMemory: the opcache memory taken by loading that file in a fresh
 *    process. It needs opcache enabled for the CLI.
 *  - peakMemory: the peak PHP memory of a fresh process after it creates a
 *    resolver on the engine and resolves once, for all four engines.
 *
 * Parameter `service` is s3 or sts. Each process is one sample, and an
 * iteration scores the mean of `--samples` processes.
 */
$options = Options::parse(
    'footprint.php',
    "smithy-php's own benchmark. File size and memory of each engine, in bytes."
);
$root = \dirname(__DIR__, 2);
$runner = $options->sampledRunner();
$report = new Report('FootprintBenchmark', 'bytes', $root);

foreach (Services::PATHS as $service => $path) {
    $engines = new Engines(Models::trait($path), $root);
    $params = Services::first($service);

    foreach ($options->engines as $engine) {
        $dynamic = \in_array($engine, ['bytecode', 'expr'], true);
        $file = $engine === 'generated-bytecode'
            ? $engines->bytecodeFile
            : $engines->sourceFile;
        $base = ['mode' => 'footprint', 'engine' => $engine, 'params' => $params]
            + ($dynamic
                ? ['traitFile' => Models::traitFile($path)]
                : [
                    'file' => $file,
                    'class' => $engine === 'generated-bytecode'
                        ? $engines->bytecodeClass
                        : $engines->sourceClass
                ]);

        $id = "FootprintBenchmark.generatedFileSize[service={$service},"
            . "engine={$engine}]";
        if (!$dynamic && $options->matches($id)) {
            $size = (float) \filesize($file);
            $report->add($id, [
                'scores' => [$size],
                'mean_ns' => $size,
                'min_ns' => $size,
                'max_ns' => $size,
                'calls' => 1
            ]);
        }

        $id = "FootprintBenchmark.opcacheMemory[service={$service},"
            . "engine={$engine}]";
        if (!$dynamic && $options->matches($id)) {
            if (Child::run($base)['opcache_bytes'] === null) {
                \fwrite(STDERR, "Skipped {$id}: opcache is not enabled.\n");
            } else {
                $report->add(
                    $id,
                    $runner->run(
                        static fn(): float => (float) Child::run(
                            $base
                        )['opcache_bytes']
                    )
                );
            }
        }

        $id = "FootprintBenchmark.peakMemory[service={$service},"
            . "engine={$engine}]";
        if ($options->matches($id)) {
            $report->add(
                $id,
                $runner->run(
                    static fn(): float => (float) Child::run($base)['peak_bytes']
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
