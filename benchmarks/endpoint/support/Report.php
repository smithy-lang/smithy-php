<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Endpoint\Support;

use Smithy\Benchmarks\Serde\Support\ResultWriter;

/**
 * Prints one line per case and writes the raw results as JSON.
 */
final class Report
{
    /** @var list<array<string, mixed>> */
    private array $entries = [];

    /**
     * @param string $suite Result file prefix and heading.
     * @param string $unit `ns` or `us` for times, or `bytes` for sizes.
     */
    public function __construct(
        private readonly string $suite,
        private readonly string $unit,
        private readonly string $root
    ) {
        \fwrite(STDOUT, "Smithy PHP endpoint benchmark: {$suite}\n");
        \fwrite(STDOUT, 'PHP ' . PHP_VERSION . ' on ' . \php_uname() . "\n\n");
    }

    /**
     * @param array{
     *     scores: list<float>,
     *     mean_ns: float,
     *     min_ns: float,
     *     max_ns: float,
     *     calls: int
     * } $stats
     */
    public function add(string $id, array $stats): void
    {
        $this->entries[] = ['id' => $id] + $stats;
        \printf(
            "%-110s %s (%s - %s) %s\n",
            $id,
            $this->format($stats['mean_ns']),
            $this->format($stats['min_ns']),
            $this->format($stats['max_ns']),
            $this->unit === 'bytes' ? 'bytes' : $this->unit . '/op'
        );
    }

    public function isEmpty(): bool
    {
        return $this->entries === [];
    }

    /**
     * Write the raw results and return the file path.
     */
    public function finish(): string
    {
        $opcache = \function_exists('opcache_get_status')
            ? \opcache_get_status(false)
            : false;
        $path = (new ResultWriter())->writeJson(
            [
                'metadata' => [
                    'suite' => $this->suite,
                    'unit' => $this->unit,
                    'php' => PHP_VERSION,
                    'os' => \php_uname('s') . ' ' . \php_uname('r') . ' '
                        . \php_uname('m'),
                    'opcache_active' => \is_array($opcache)
                        && !empty($opcache['opcache_enabled']),
                    'jit' => (string) \ini_get('opcache.jit'),
                    'revision' => $this->revision(),
                ],
                'benchmarks' => $this->entries,
            ],
            (\getenv('SMITHY_BENCHMARK_RESULTS_DIR') ?: '')
                ?: $this->root . '/build/benchmarks/results',
            'endpoint-' . $this->suite
        );
        \fwrite(STDOUT, "\nRaw results: {$path}\n");

        return $path;
    }

    private function format(float $nanoseconds): string
    {
        return match ($this->unit) {
            'us' => \number_format($nanoseconds / 1000, 3),
            'bytes' => \number_format($nanoseconds, 0),
            default => \number_format($nanoseconds, 1)
        };
    }

    private function revision(): string
    {
        $head = @\shell_exec(
            'git -C ' . \escapeshellarg($this->root)
                . ' rev-parse --short HEAD 2>/dev/null'
        );

        return \is_string($head) ? \trim($head) : 'unknown';
    }
}
