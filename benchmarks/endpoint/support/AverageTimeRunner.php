<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Endpoint\Support;

/**
 * Measures average time per call the way a JMH `AverageTime` benchmark
 * does: warmup iterations, then measured iterations of fixed duration, with
 * one score per iteration.
 *
 * Calls run in batches, so the clock is read once per batch rather than
 * once per call. Batch size grows until a batch takes a few milliseconds.
 */
final class AverageTimeRunner
{
    private const MIN_BATCH_NANOSECONDS = 2_000_000;

    public function __construct(
        private readonly int $warmupIterations = 2,
        private readonly int $iterations = 3,
        private readonly float $iterationSeconds = 1.0
    ) {
        if ($warmupIterations < 0
            || $iterations < 1
            || $iterationSeconds <= 0
        ) {
            throw new \InvalidArgumentException(
                'Invalid benchmark iteration settings.'
            );
        }
    }

    /**
     * @param \Closure(): mixed $benchmark
     *
     * @return array{
     *     scores: list<float>,
     *     mean_ns: float,
     *     min_ns: float,
     *     max_ns: float,
     *     calls: int
     * }
     */
    public function run(\Closure $benchmark): array
    {
        $batch = 1;
        for ($i = 0; $i < $this->warmupIterations; $i++) {
            $this->iteration($benchmark, $batch);
        }

        $scores = [];
        $calls = 0;
        for ($i = 0; $i < $this->iterations; $i++) {
            [$score, $count] = $this->iteration($benchmark, $batch);
            $scores[] = $score;
            $calls += $count;
        }

        return [
            'scores' => $scores,
            'mean_ns' => \array_sum($scores) / \count($scores),
            'min_ns' => \min($scores),
            'max_ns' => \max($scores),
            'calls' => $calls
        ];
    }

    /**
     * @param \Closure(): mixed $benchmark
     *
     * @return array{0: float, 1: int} Nanoseconds per call and call count.
     */
    private function iteration(\Closure $benchmark, int &$batch): array
    {
        $limit = (int) ($this->iterationSeconds * 1_000_000_000);
        $total = 0;
        $calls = 0;
        while ($total < $limit) {
            $start = \hrtime(true);
            for ($i = 0; $i < $batch; $i++) {
                $benchmark();
            }
            $elapsed = \hrtime(true) - $start;
            $total += $elapsed;
            $calls += $batch;
            if ($elapsed < self::MIN_BATCH_NANOSECONDS && $batch < 1 << 20) {
                $batch *= 2;
            }
        }

        return [$total / $calls, $calls];
    }
}
