#!/usr/bin/env php
<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

use Smithy\Benchmarks\Endpoint\Support\{Engines, Models, Options, Report, Services};

require __DIR__ . '/bootstrap.php';

/*
 * smithy-php's own benchmark, not a port of a smithy-java class.
 *
 * WarmResolveBenchmark.resolveMixed: the time of one warm resolve, cycling
 * through a mix of typical requests (see Services::mix()). Parameter `service`
 * is s3 or sts, and `engine` is any of the four engines. AverageTime,
 * nanoseconds, with the same iteration counts as the smithy-java ports.
 */
$options = Options::parse(
    'warm-resolve.php',
    "smithy-php's own benchmark. Warm resolve over a mix of typical requests. "
        . 'Times in nanoseconds per call.'
);
$root = \dirname(__DIR__, 2);
$runner = $options->runner();
$report = new Report('WarmResolveBenchmark', 'ns', $root);

foreach (Services::PATHS as $service => $path) {
    $engines = new Engines(Models::trait($path), $root);
    $mix = Services::mix($service);
    $count = \count($mix);

    foreach ($options->engines as $engine) {
        $id = "WarmResolveBenchmark.resolveMixed[service={$service},"
            . "engine={$engine}]";
        if (!$options->matches($id)) {
            continue;
        }

        $resolve = $engines->factory($engine)();
        foreach ($mix as $params) {
            $resolve($params);
        }
        $index = 0;
        $report->add(
            $id,
            $runner->run(
                static function () use ($resolve, $mix, $count, &$index): mixed {
                    return $resolve($mix[$index++ % $count]);
                }
            )
        );
    }
}

if ($report->isEmpty()) {
    \fwrite(STDERR, "No benchmark cases matched the filter.\n");

    exit(1);
}
$report->finish();
