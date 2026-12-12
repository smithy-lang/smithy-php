#!/usr/bin/env php
<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

use Smithy\Benchmarks\Endpoint\Support\{Engines, Models, Options, Report};

require __DIR__ . '/bootstrap.php';

/*
 * Port of smithy-java LambdaEndpointBenchmark (AverageTime, nanoseconds).
 *
 * smithy-java compiles the rule set through its optimization pipeline. Here
 * the trait is the aws-models Lambda BDD. smithy-java runs one engine, and
 * this port runs all four.
 */
$options = Options::parse(
    'lambda-endpoint.php',
    'Port of smithy-java LambdaEndpointBenchmark. Times in nanoseconds per call.'
);
$root = \dirname(__DIR__, 2);

$trait = Models::trait('lambda/2015-03-31');
$engines = new Engines($trait, $root);
$runner = $options->runner();
$report = new Report('LambdaEndpointBenchmark', 'ns', $root);

$cases = [
    'usEast1NoFipsNoDualStack' => [
        'Region' => 'us-east-1',
        'UseFIPS' => false,
        'UseDualStack' => false
    ],
    'usGovEast1FipsDualStack' => [
        'Region' => 'us-gov-east-1',
        'UseFIPS' => true,
        'UseDualStack' => true
    ]
];

foreach ($options->engines as $engine) {
    $resolve = $engines->factory($engine)();
    foreach ($cases as $case => $params) {
        $id = "LambdaEndpointBenchmark.{$case}[engine={$engine}]";
        if (!$options->matches($id)) {
            continue;
        }
        $resolve($params);
        $report->add(
            $id,
            $runner->run(static fn(): mixed => $resolve($params))
        );
    }
}

if ($report->isEmpty()) {
    \fwrite(STDERR, "No benchmark cases matched the filter.\n");

    exit(1);
}
$report->finish();
