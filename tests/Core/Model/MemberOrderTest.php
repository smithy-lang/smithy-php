<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Core\Model;

use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider
};
use PHPUnit\Framework\TestCase;
use Smithy\Core\Model\MemberOrder;

#[CoversClass(MemberOrder::class)]
final class MemberOrderTest extends TestCase
{
    public function testSortsRequiredThenDefaultedThenRestInModelOrder(): void
    {
        $members = [
            'note' => [],
            'count' => ['traits' => ['smithy.api#default' => 0]],
            'id' => ['traits' => ['smithy.api#required' => []]],
            'flag' => ['traits' => ['smithy.api#default' => false]],
            'key' => ['traits' => ['smithy.api#required' => []]]
        ];

        self::assertSame(
            ['id', 'key', 'count', 'flag', 'note'],
            \array_keys(MemberOrder::sort($members, false))
        );
        self::assertSame(
            ['id', 'key', 'note', 'count', 'flag'],
            \array_keys(MemberOrder::sort($members, true))
        );
    }

    /**
     * @param array<string, mixed> $member
     */
    #[DataProvider('defaultedMembers')]
    public function testDetectsEmittedDefaults(
        array $member,
        bool $clientOptional,
        bool $expected
    ): void
    {
        self::assertSame(
            $expected,
            MemberOrder::isDefaulted($member, $clientOptional)
        );
    }

    /**
     * @return array<string, array{array<string, mixed>, bool, bool}>
     */
    public static function defaultedMembers(): array
    {
        $default = static fn(mixed $value): array => [
            'traits' => ['smithy.api#default' => $value]
        ];

        return [
            'string' => [$default('a'), false, true],
            'integer' => [$default(0), false, true],
            'float' => [$default(1.5), false, true],
            'boolean' => [$default(true), false, true],
            'empty collection' => [$default([]), false, true],
            'null' => [$default(null), false, false],
            'non-empty list' => [$default(['a']), false, false],
            'no default' => [[], false, false],
            'client optional shape' => [$default('a'), true, false],
            'client optional member' => [
                [
                    'traits' => [
                        'smithy.api#default' => 'a',
                        'smithy.api#clientOptional' => []
                    ]
                ],
                false,
                false
            ]
        ];
    }
}
