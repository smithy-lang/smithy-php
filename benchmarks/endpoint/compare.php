#!/usr/bin/env php
<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

/*
 * Summarize endpoint benchmark result files as a before/after table.
 *
 *   php benchmarks/endpoint/compare.php <results-directory>
 *
 * Reads every `endpoint-*.json` file in the directory. For each case it
 * takes the median of the per-run means, and shows the lowest and highest
 * per-iteration score seen. Before and after pairs are `bytecode` to `expr`
 * and `generated-bytecode` to `generated-source`.
 */
if ($argc < 2 || !\is_dir($argv[1])) {
    \fwrite(STDERR, "Usage: php benchmarks/endpoint/compare.php <dir>\n");

    exit(2);
}

/** @var array<string, array{unit: string, means: list<float>, min: float, max: float}> $cases */
$cases = [];
$files = \glob($argv[1] . '/endpoint-*.json') ?: [];
foreach ($files as $file) {
    $data = \json_decode((string) \file_get_contents($file), true);
    $unit = (string) $data['metadata']['unit'];
    foreach ($data['benchmarks'] as $entry) {
        $id = (string) $entry['id'];
        $cases[$id] ??= [
            'unit' => $unit,
            'means' => [],
            'min' => INF,
            'max' => 0.0
        ];
        $cases[$id]['means'][] = $entry['mean_ns'];
        $cases[$id]['min'] = \min($cases[$id]['min'], $entry['min_ns']);
        $cases[$id]['max'] = \max($cases[$id]['max'], $entry['max_ns']);
    }
}

$divisor = static fn(string $unit): int => $unit === 'us' ? 1000 : 1;
$median = static function (array $values): float {
    \sort($values);
    $n = \count($values);

    return $n % 2 === 1
        ? $values[intdiv($n, 2)]
        : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
};

$pairs = [
    ['bytecode', 'expr'],
    ['generated-bytecode', 'generated-source']
];
\printf(
    "| Case | Path | Unit | Before | After | After/Before | Runs |\n"
    . "| --- | --- | --- | ---: | ---: | ---: | ---: |\n"
);
\ksort($cases);
$done = [];
foreach ($cases as $id => $case) {
    foreach ($pairs as [$before, $after]) {
        if (!\str_contains($id, "engine={$before}]")
            && !\str_contains($id, "engine={$before},")
        ) {
            continue;
        }
        $afterId = \str_replace("engine={$before}", "engine={$after}", $id);
        if (!isset($cases[$afterId])) {
            // The Expr path has no trace, so only the bytecode side exists.
            \printf(
                "| `%s` | %s | %s | %s | n/a | n/a | %d |\n",
                \preg_replace('/,?engine=[^\],]+/', '', $id),
                $before,
                $case['unit'],
                \number_format(
                    $median($case['means']) / $divisor($case['unit']),
                    1
                ),
                \count($case['means'])
            );

            continue;
        }
        $d = $divisor($case['unit']);
        $decimals = $case['unit'] === 'bytes' ? 0 : ($d === 1 ? 1 : 2);
        $b = $median($case['means']) / $d;
        $a = $median($cases[$afterId]['means']) / $d;
        $name = \str_replace(
            ['[]', ',]'],
            ['', ']'],
            (string) \preg_replace('/,?engine=[^\],]+/', '', $id)
        );
        \printf(
            "| `%s` | %s to %s | %s | %s (%s - %s) | %s (%s - %s) | %.2fx | %d |\n",
            $name,
            $before,
            $after,
            $case['unit'],
            \number_format($b, $decimals),
            \number_format($case['min'] / $d, $decimals),
            \number_format($case['max'] / $d, $decimals),
            \number_format($a, $decimals),
            \number_format($cases[$afterId]['min'] / $d, $decimals),
            \number_format($cases[$afterId]['max'] / $d, $decimals),
            $a / $b,
            \count($case['means'])
        );
    }
}
