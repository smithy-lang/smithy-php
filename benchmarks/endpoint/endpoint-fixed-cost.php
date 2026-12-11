#!/usr/bin/env php
<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

use Smithy\Benchmarks\Endpoint\Support\{Engines, Options, Report};

require __DIR__ . '/bootstrap.php';

/*
 * Port of smithy-java EndpointFixedCostBenchmark (AverageTime,
 * nanoseconds), parameter `ruleset`: constant, template, oneCondition,
 * templateLong, partition, hostLabel, virtualHostable, substring.
 *
 * smithy-java builds each BDD from a rule set JSON with its CFG compiler.
 * smithy-php has no rule-set compiler, so the traits below are the BDD those
 * rule sets produce: no node for a rule set without conditions, and one node
 * with a single condition otherwise. The rules, parameters, and results are
 * the same as smithy-java's. The only input is Region `us-west-2`.
 */
$options = Options::parse(
    'endpoint-fixed-cost.php',
    'Port of smithy-java EndpointFixedCostBenchmark. Times in nanoseconds per '
        . 'call.'
);
$root = \dirname(__DIR__, 2);
$runner = $options->runner();
$report = new Report('EndpointFixedCostBenchmark', 'ns', $root);

$region = [
    'type' => 'string',
    'builtIn' => 'AWS::Region',
    'required' => true
];
$bucket = ['type' => 'string', 'required' => false];
$bucketDefault = static fn(string $value): array => [
    'type' => 'string',
    'required' => true,
    'default' => $value
];
$url = static fn(string $url): array => [
    'type' => 'endpoint',
    'endpoint' => ['url' => $url]
];
$fallback = $url('https://svc.{Region}.amazonaws.com');
$long = $url('https://{Bucket}.svc.{Region}.amazonaws.com');

$rulesets = [
    'constant' => fixedCostTrait(
        ['Region' => $region],
        [],
        [$url('https://example.amazonaws.com')]
    ),
    'template' => fixedCostTrait(['Region' => $region], [], [$fallback]),
    'oneCondition' => fixedCostTrait(
        ['Region' => $region, 'Bucket' => $bucket],
        [['fn' => 'isSet', 'argv' => [['ref' => 'Bucket']]]],
        [$long, $fallback]
    ),
    'templateLong' => fixedCostTrait(
        ['Region' => $region, 'Bucket' => $bucketDefault('my-bucket-name')],
        [],
        [$long]
    ),
    'partition' => fixedCostTrait(
        ['Region' => $region],
        [[
            'fn' => 'aws.partition',
            'argv' => [['ref' => 'Region']],
            'assign' => 'p'
        ]],
        [$url('https://svc.{Region}.{p#dnsSuffix}'), $fallback]
    ),
    'hostLabel' => fixedCostTrait(
        ['Region' => $region, 'Bucket' => $bucketDefault('my-bucket-name')],
        [['fn' => 'isValidHostLabel', 'argv' => [['ref' => 'Bucket'], false]]],
        [$long, $fallback]
    ),
    'virtualHostable' => fixedCostTrait(
        ['Region' => $region, 'Bucket' => $bucketDefault('my-bucket-name')],
        [[
            'fn' => 'aws.isVirtualHostableS3Bucket',
            'argv' => [['ref' => 'Bucket'], false]
        ]],
        [$long, $fallback]
    ),
    'substring' => fixedCostTrait(
        [
            'Region' => $region,
            'Bucket' => $bucketDefault('my-bucket-name--x-s3')
        ],
        [[
            'fn' => 'stringEquals',
            'argv' => [
                [
                    'fn' => 'coalesce',
                    'argv' => [
                        [
                            'fn' => 'substring',
                            'argv' => [['ref' => 'Bucket'], 0, 6, true]
                        ],
                        ''
                    ]
                ],
                '--x-s3'
            ]
        ]],
        [$long, $fallback]
    )
];

$params = ['Region' => 'us-west-2'];
foreach ($rulesets as $name => $trait) {
    $engines = new Engines($trait, $root);
    foreach ($options->engines as $engine) {
        $resolve = $engines->factory($engine)();
        $endpoint = $resolve($params);
        if ($engine === 'bytecode') {
            \fwrite(STDOUT, "[fixed-cost] {$name} -> {$endpoint->url}\n");
        }

        $id = "EndpointFixedCostBenchmark.resolve[ruleset={$name},"
            . "engine={$engine}]";
        if (!$options->matches($id)) {
            continue;
        }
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

/**
 * Build the BDD trait of a rule set with at most one condition.
 *
 * Results are the rules in order. With one condition, the first result
 * applies when it holds and the second when it does not.
 *
 * @param array<string, array<string, mixed>> $parameters
 * @param list<array<string, mixed>> $conditions
 * @param list<array<string, mixed>> $results
 *
 * @return array<string, mixed>
 */
function fixedCostTrait(
    array $parameters,
    array $conditions,
    array $results
): array
{
    $offset = 100_000_000;
    $triples = [[-1, 1, -1]];
    $root = $offset + 1;
    if ($conditions !== []) {
        $triples[] = [0, $offset + 1, $offset + 2];
        $root = 2;
    }
    $bytes = '';
    foreach ($triples as $triple) {
        foreach ($triple as $value) {
            $bytes .= \pack('N', $value & 0xFFFFFFFF);
        }
    }

    return [
        'parameters' => $parameters,
        'conditions' => $conditions,
        'results' => $results,
        'nodes' => \base64_encode($bytes),
        'nodeCount' => \count($triples),
        'root' => $root
    ];
}
