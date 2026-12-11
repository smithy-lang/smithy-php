<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Endpoint\Support;

/**
 * Command-line options shared by the endpoint benchmark scripts.
 */
final class Options
{
    /**
     * @param list<string> $engines
     */
    private function __construct(
        public readonly ?string $filter,
        public readonly int $warmupIterations,
        public readonly int $iterations,
        public readonly float $iterationSeconds,
        public readonly array $engines,
        public readonly int $samples
    ) {}

    /**
     * Parse `$argv`, print help and exit when asked.
     */
    public static function parse(string $script, string $description): self
    {
        $options = \getopt('', [
            'help',
            'filter:',
            'warmup-iterations:',
            'iterations:',
            'iteration-time:',
            'engines:',
            'samples:',
        ]);

        if (isset($options['help'])) {
            $engines = \implode(', ', Engines::ALL);
            \fwrite(STDOUT, <<<HELP
Usage: php benchmarks/endpoint/{$script} [options]

{$description}

Options:
  --filter=TEXT              Run case IDs containing TEXT
  --warmup-iterations=N      Warmup iterations per case (default: 2)
  --iterations=N             Measured iterations per case (default: 3)
  --iteration-time=SECONDS   Seconds per iteration (default: 1)
  --engines=LIST             Comma-separated engines (default: all)
                             Engines: {$engines}
  --samples=N                Processes or requests per iteration, for scripts
                             that start them (default: 10)
  --help                     Show this help

Set SMITHY_AWS_MODELS_DIR to a checkout of aws/aws-models.

HELP);

            exit(0);
        }

        $engines = isset($options['engines'])
            ? \explode(',', (string) $options['engines'])
            : Engines::ALL;
        foreach ($engines as $engine) {
            if (!\in_array($engine, Engines::ALL, true)) {
                \fwrite(STDERR, "Unknown engine: {$engine}\n");

                exit(2);
            }
        }

        return new self(
            isset($options['filter']) ? (string) $options['filter'] : null,
            (int) ($options['warmup-iterations'] ?? 2),
            (int) ($options['iterations'] ?? 3),
            (float) ($options['iteration-time'] ?? 1),
            \array_values($engines),
            \max(1, (int) ($options['samples'] ?? 10))
        );
    }

    /**
     * Return a runner for measurements taken once per process or request.
     */
    public function sampledRunner(): SampledRunner
    {
        return new SampledRunner(
            $this->warmupIterations,
            $this->iterations,
            $this->samples
        );
    }

    public function runner(): AverageTimeRunner
    {
        return new AverageTimeRunner(
            $this->warmupIterations,
            $this->iterations,
            $this->iterationSeconds
        );
    }

    public function matches(string $id): bool
    {
        return $this->filter === null
            || \stripos($id, $this->filter) !== false;
    }
}
