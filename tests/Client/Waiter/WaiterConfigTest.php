<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Waiter;

use PHPUnit\Framework\TestCase;
use Smithy\Client\RequestOverrideConfig;
use Smithy\Client\Waiter\WaiterConfig;

final class WaiterConfigTest extends TestCase
{
    public function testStoresOptionalDelayOverrides(): void
    {
        $overrides = RequestOverrideConfig::fromArray([
            '@http' => ['headers' => ['x-waiter' => 'value']]
        ]);
        $config = new WaiterConfig(
            minDelay: 3,
            maxDelay: 30,
            requestOverrides: $overrides
        );

        self::assertSame(3, $config->minDelay);
        self::assertSame(30, $config->maxDelay);
        self::assertSame($overrides, $config->requestOverrides);
    }

    public function testRejectsMaximumBelowMinimum(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new WaiterConfig(3, 2);
    }
}
