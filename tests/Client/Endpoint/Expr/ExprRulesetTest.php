<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Endpoint\Expr;

use PHPUnit\Framework\TestCase;
use Smithy\Client\Endpoint\Expr\ExprCompiler;
use Smithy\Client\Endpoint\Expr\ExprLowering;
use Smithy\Tests\Client\Endpoint\Expr\Utils\ResolverSet;
use Smithy\Tests\Client\Endpoint\Expr\Utils\StringEqualsTraitFixture;

/**
 * Check that ruleset and closure building defers per-node work.
 */
final class ExprRulesetTest extends TestCase
{
    public function testBuildsConditionsAndResultsOnFirstUse(): void
    {
        $trait = StringEqualsTraitFixture::build('abc');
        $trait['results'][1]['endpoint']['url'] = '{Missing}';
        $functions = ResolverSet::functions();

        $ruleset = (new ExprCompiler($functions))->compile($trait);
        $evaluator = (new ExprLowering($functions))->lower($ruleset);

        $this->assertSame(
            'https://match.example',
            $evaluator->evaluate(['Other' => 'abc'])->url
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unknown template reference: Missing');
        $evaluator->evaluate(['Other' => 'xyz']);
    }

    public function testEagerLoweringReportsBadResultAtOnce(): void
    {
        $trait = StringEqualsTraitFixture::build('abc');
        $trait['results'][1]['endpoint']['url'] = '{Missing}';
        $functions = ResolverSet::functions();
        $ruleset = (new ExprCompiler($functions))->compile($trait);

        $this->expectException(\RuntimeException::class);
        (new ExprLowering($functions))->lower($ruleset, true);
    }
}
