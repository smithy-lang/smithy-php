<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Endpoint\Expr;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Smithy\Tests\Client\Endpoint\Expr\Utils\ResolverSet;
use Smithy\Tests\Client\Endpoint\Expr\Utils\StringEqualsTraitFixture;

/**
 * Check string literal arguments of `stringEquals` in every resolver.
 *
 * A literal with a reference is a template. A plain or empty literal is a
 * constant.
 */
final class ExprStringLiteralTest extends TestCase
{
    /**
     * @param array<string, mixed> $params
     */
    #[DataProvider('caseProvider')]
    public function testResolvesStringLiteralArguments(
        string $literal,
        array $params,
        string $url
    ): void
    {
        $resolvers = ResolverSet::build(StringEqualsTraitFixture::build($literal));
        foreach (['closures', 'source', 'split'] as $name) {
            $outcome = ResolverSet::outcome($resolvers[$name], $params);

            $this->assertSame($url, $outcome['url'] ?? null, $name);
        }
    }

    /**
     * The bytecode compiler compares a string literal that holds a
     * reference against its raw text, so this resolver differs from the
     * others. This test records that difference.
     */
    public function testBytecodeComparesTemplateLiteralAsRawText(): void
    {
        $resolver = ResolverSet::build(
            StringEqualsTraitFixture::build('{Region}')
        )['bytecode'];

        $same = ResolverSet::outcome(
            $resolver,
            ['Region' => 'us-east-1', 'Other' => 'us-east-1']
        );
        $raw = ResolverSet::outcome(
            $resolver,
            ['Region' => 'us-east-1', 'Other' => '{Region}']
        );

        $this->assertSame('https://other.example', $same['url']);
        $this->assertSame('https://match.example', $raw['url']);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function caseProvider(): iterable
    {
        yield 'template equals reference value' => [
            '{Region}',
            ['Region' => 'us-east-1', 'Other' => 'us-east-1'],
            'https://match.example'
        ];
        yield 'template differs from its own text' => [
            '{Region}',
            ['Region' => 'us-east-1', 'Other' => '{Region}'],
            'https://other.example'
        ];
        yield 'template with prefix' => [
            'pre-{Region}',
            ['Region' => 'x', 'Other' => 'pre-x'],
            'https://match.example'
        ];
        yield 'empty literal matches empty string' => [
            '',
            ['Other' => ''],
            'https://match.example'
        ];
        yield 'empty literal rejects other value' => [
            '',
            ['Other' => 'a'],
            'https://other.example'
        ];
        yield 'plain literal matches' => [
            'abc',
            ['Other' => 'abc'],
            'https://match.example'
        ];
        yield 'escaped braces are literal text' => [
            '{{Region}}',
            ['Region' => 'x', 'Other' => '{Region}'],
            'https://match.example'
        ];
    }
}
