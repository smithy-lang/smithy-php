<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Integration;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Smithy\Codegen\Integration\CodegenIntegrationInterface;
use Smithy\Codegen\Integration\CodegenIntegrationSorter;
use Smithy\Tests\Codegen\Integration\Utils\SortableIntegration;

#[CoversClass(CodegenIntegrationSorter::class)]
final class CodegenIntegrationSorterTest extends TestCase
{
    public function testOrdersByDependenciesThenPriority(): void
    {
        $ordered = CodegenIntegrationSorter::sort([
            new SortableIntegration('last', 100, after: ['first']),
            new SortableIntegration('first'),
            new SortableIntegration('middle', 10)
        ]);

        $this->assertSame(
            ['middle', 'first', 'last'],
            \array_map(
                static fn(CodegenIntegrationInterface $integration): string =>
                    $integration->name(),
                $ordered
            )
        );
    }

    public function testRejectsDuplicateNames(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Duplicate codegen integration name: duplicate'
        );

        CodegenIntegrationSorter::sort([
            new SortableIntegration('duplicate'),
            new SortableIntegration('duplicate')
        ]);
    }

    public function testRejectsDependencyCycles(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Codegen integration ordering contains a cycle: first, second'
        );

        CodegenIntegrationSorter::sort([
            new SortableIntegration('first', after: ['second']),
            new SortableIntegration('second', after: ['first'])
        ]);
    }

    public function testOrdersNumericStringNames(): void
    {
        $ordered = CodegenIntegrationSorter::sort([
            new SortableIntegration('2', after: ['1']),
            new SortableIntegration('1')
        ]);

        $this->assertSame(
            ['1', '2'],
            \array_map(
                static fn(CodegenIntegrationInterface $integration): string =>
                    $integration->name(),
                $ordered
            )
        );
    }
}
