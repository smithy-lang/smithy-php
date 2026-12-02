<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Auth\Utils;

use Smithy\Auth\{
    ChainIdentityProviderInterface,
    ChainSetup,
    IdentityInterface,
    OrderingConstraint
};

/**
 * Test provider that writes the `region` property during setup.
 *
 * @implements ChainIdentityProviderInterface<IdentityInterface>
 */
final class PropertyWriterProviderFixture implements
    ChainIdentityProviderInterface
{
    public function __construct(private readonly CallLogFixture $log) {}

    public function name(): string
    {
        return 'writer';
    }

    public function ordering(): OrderingConstraint
    {
        return OrderingConstraint::standard('slot-a');
    }

    public function featureIds(): array
    {
        return [];
    }

    public function setup(ChainSetup $setup): void
    {
        $this->log->calls[] = 'writer';
        $setup->setProperty('region', 'test-region');
    }
}
