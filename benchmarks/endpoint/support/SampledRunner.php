<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Endpoint\Support;

/**
 * Scores a measurement that can only be taken once per process or request.
 *
 * It keeps the shape of {@see AverageTimeRunner}: warmup iterations that
 * are discarded, then measured iterations with one score each. An
 * iteration takes a fixed number of samples and scores their mean.
 */
final class SampledRunner
{
    public function __construct(
        private readonly int $warmupIterations = 2,
        private readonly int $iterations = 3,
        private readonly int $samples = 10
    ) {
        if ($warmupIterations < 0 || $iterations < 1 || $samples < 1) {
            throw new \InvalidArgumentException(
                'Invalid benchmark iteration settings.'
            );
        }
    }

    /**
     * @param \Closure(): float $sample Takes one measurement.
     *
     * @return array{
     *     scores: list<float>,
     *     mean_ns: float,
     *     min_ns: float,
     *     max_ns: float,
     *     calls: int
     * }
     */
    public function run(\Closure $sample): array
    {
        for ($i = 0; $i < $this->warmupIterations * $this->samples; $i++) {
            $sample();
        }

        $scores = [];
        for ($i = 0; $i < $this->iterations; $i++) {
            $sum = 0.0;
            for ($j = 0; $j < $this->samples; $j++) {
                $sum += $sample();
            }
            $scores[] = $sum / $this->samples;
        }

        return [
            'scores' => $scores,
            'mean_ns' => \array_sum($scores) / \count($scores),
            'min_ns' => \min($scores),
            'max_ns' => \max($scores),
            'calls' => $this->iterations * $this->samples
        ];
    }
}
