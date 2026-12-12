<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Endpoint\Support;

/**
 * Loads service endpoint models from a checkout of aws/aws-models.
 *
 * The directory comes from the `SMITHY_AWS_MODELS_DIR` environment
 * variable. It holds `<service>/<version>/endpoint-bdd-1.json` and
 * `endpoint-tests-1.json`.
 */
final class Models
{
    private function __construct() {}

    /**
     * @return array<string, mixed>
     */
    public static function trait(string $servicePath): array
    {
        return self::read($servicePath . '/endpoint-bdd-1.json');
    }

    /**
     * Return the path of a trait file, for processes that read it themselves.
     */
    public static function traitFile(string $servicePath): string
    {
        self::read($servicePath . '/endpoint-bdd-1.json');

        return (string) \getenv('SMITHY_AWS_MODELS_DIR') . '/' . $servicePath
            . '/endpoint-bdd-1.json';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function testCases(string $servicePath): array
    {
        $tests = self::read($servicePath . '/endpoint-tests-1.json');

        return $tests['testCases'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function read(string $relative): array
    {
        $dir = \getenv('SMITHY_AWS_MODELS_DIR');
        if ($dir === false || $dir === '') {
            self::fail(
                'SMITHY_AWS_MODELS_DIR is not set. Point it at a checkout '
                . 'of aws/aws-models.'
            );
        }
        $file = $dir . '/' . $relative;
        $json = \is_file($file) ? \file_get_contents($file) : false;
        if ($json === false) {
            self::fail(
                "Model file not found: {$file}\n"
                . 'Set SMITHY_AWS_MODELS_DIR to a checkout of aws/aws-models.'
            );
        }

        return \json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    private static function fail(string $message): never
    {
        \fwrite(STDERR, $message . "\n");

        exit(1);
    }
}
