<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Endpoint\Expr;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Smithy\Core\Endpoint\Endpoint;
use Smithy\Tests\Client\Endpoint\Expr\Utils\ResolverSet;
use Smithy\Tests\Codegen\Generator\Fixtures\EndpointRulesetFixtures;

/**
 * Check that closures and emitted source resolve like the bytecode VM.
 *
 * Cases come from the repo's endpoint ruleset fixtures and from the
 * `endpoint-bdd-1.json` and `endpoint-tests-1.json` files of the S3 and STS
 * models. Set `SMITHY_AWS_MODELS_DIR` to a checkout of aws/aws-models to run the
 * model cases.
 */
final class ExprEquivalenceTest extends TestCase
{
    private const MODELS = [
        's3' => 's3/2006-03-01',
        'sts' => 'sts/2011-06-15'
    ];

    /**
     * @var array<string, array<string, \Closure(array<string, mixed>): Endpoint>>
     */
    private static array $sets = [];

    /**
     * @param array<string, mixed> $trait
     * @param array<string, mixed> $params
     */
    #[DataProvider('fixtureProvider')]
    public function testFixtureCasesMatchBytecode(
        string $name,
        array $trait,
        array $params
    ): void
    {
        $this->assertSameOutcome($name, $trait, $params);
    }

    /**
     * @param array<string, mixed> $params
     * @param array<string, mixed> $expect
     */
    #[DataProvider('modelProvider')]
    public function testModelCasesMatchBytecode(
        string $service,
        array $params,
        array $expect
    ): void
    {
        if ($service === '') {
            $this->markTestSkipped(
                'AWS model cases skipped. Set SMITHY_AWS_MODELS_DIR to a '
                    . 'checkout of aws/aws-models (s3/2006-03-01 and '
                    . 'sts/2011-06-15 with endpoint-bdd-1.json and '
                    . 'endpoint-tests-1.json). Looked in: '
                    . self::modelsDir()
            );
        }
        $outcome = $this->assertSameOutcome(
            $service,
            self::loadTrait($service),
            $params
        );

        if (isset($expect['error'])) {
            $this->assertSame($expect['error'], $outcome['error'][1] ?? null);

            return;
        }
        $endpoint = $expect['endpoint'];
        $this->assertSame($endpoint['url'], $outcome['url'] ?? null);
        $this->assertEquals($endpoint['properties'] ?? [], $outcome['properties']);
        $this->assertEquals($endpoint['headers'] ?? [], $outcome['headers']);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, array<string, mixed>}>
     */
    public static function fixtureProvider(): iterable
    {
        foreach (EndpointRulesetFixtures::all() as $name => [$trait, $cases]) {
            foreach ($cases as $i => [$params]) {
                yield "{$name} #{$i}" => [$name, $trait, $params];
            }
        }
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, array<string, mixed>}>
     */
    public static function modelProvider(): iterable
    {
        $found = false;
        foreach (self::MODELS as $service => $dir) {
            $file = self::modelsDir() . "/{$dir}/endpoint-tests-1.json";
            if (!\is_file($file)) {
                continue;
            }
            $found = true;
            $tests = \json_decode((string) \file_get_contents($file), true);
            foreach ($tests['testCases'] as $i => $case) {
                yield "{$service} #{$i} {$case['documentation']}" => [
                    $service,
                    $case['params'] ?? [],
                    $case['expect']
                ];
            }
        }
        if (!$found) {
            yield 'AWS models not found' => ['', [], []];
        }
    }

    /**
     * @param array<string, mixed> $trait
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    private function assertSameOutcome(
        string $key,
        array $trait,
        array $params
    ): array
    {
        self::$sets[$key] ??= ResolverSet::build($trait);
        $outcomes = [];
        foreach (self::$sets[$key] as $name => $resolver) {
            $outcomes[$name] = ResolverSet::outcome($resolver, $params);
        }

        foreach (['closures', 'eager', 'source', 'split'] as $name) {
            $this->assertSame($outcomes['bytecode'], $outcomes[$name], $name);
        }

        return $outcomes['bytecode'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function loadTrait(string $service): array
    {
        $file = self::modelsDir() . '/' . self::MODELS[$service]
            . '/endpoint-bdd-1.json';

        return \json_decode((string) \file_get_contents($file), true);
    }

    private static function modelsDir(): string
    {
        $dir = \getenv('SMITHY_AWS_MODELS_DIR');

        return $dir === false || $dir === ''
            ? '/Users/obrins/Development/smithy-php/aws-models'
            : $dir;
    }
}
