<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Endpoint\Support;

/**
 * Runs one measurement in a fresh PHP process.
 *
 * The process runs `child-process.php` with the parent's opcache and JIT
 * settings, and prints one JSON object with its measurements.
 */
final class Child
{
    private const INHERITED_INI = [
        'opcache.enable_cli',
        'opcache.jit',
        'opcache.jit_buffer_size',
    ];

    private function __construct() {}

    /**
     * @param array<string, mixed> $args Arguments for `child-process.php`.
     *
     * @return array<string, mixed>
     */
    public static function run(array $args): array
    {
        $command = [PHP_BINARY, ...self::flags(),
            __DIR__ . '/child-process.php',
            \json_encode($args, JSON_THROW_ON_ERROR)];
        $process = \proc_open(
            $command,
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!\is_resource($process)) {
            throw new \RuntimeException('Unable to start a PHP process.');
        }

        $output = (string) \stream_get_contents($pipes[1]);
        $errors = (string) \stream_get_contents($pipes[2]);
        \fclose($pipes[1]);
        \fclose($pipes[2]);
        $code = \proc_close($process);
        $data = \json_decode($output, true);
        if ($code !== 0 || !\is_array($data)) {
            throw new \RuntimeException(
                "Child process failed ({$code}): {$errors}{$output}"
            );
        }

        return $data;
    }

    /**
     * Return `-d` flags that copy the parent's opcache settings, and let
     * opcache store freshly generated files.
     *
     * @return list<string>
     */
    public static function flags(): array
    {
        $flags = [];
        foreach (self::INHERITED_INI as $name) {
            $value = \ini_get($name);
            if ($value !== false) {
                $flags[] = '-d';
                $flags[] = "{$name}={$value}";
            }
        }

        // Opcache skips files changed in the last two seconds by default,
        // and the generated class files are written just before they run.
        $flags[] = '-d';
        $flags[] = 'opcache.file_update_protection=0';

        return $flags;
    }
}
