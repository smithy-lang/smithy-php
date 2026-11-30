<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Waiter\Generated\Waiter;

use Smithy\Client\ClientInterface;
use Smithy\Client\RequestOverrideConfig;
use Smithy\Client\Waiter\WaiterConfig;
use Smithy\Client\Waiter\WaiterFailureException;
use Smithy\Client\Waiter\WaiterResult;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Input\GetThingInput;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Output\GetThingOutput;

/**
 * Public contract for the Waiter service client.
 */
interface WaiterClientInterface extends ClientInterface
{
    public function getThing(GetThingInput $input, ?RequestOverrideConfig $overrides = null): GetThingOutput;

    /**
     * Wait until the thing is ready.
     *
     * @param float $maxWaitTime Maximum total wait time in seconds.
     *
     * @return WaiterResult Terminal output or accepted error.
     * @throws WaiterFailureException If waiting does not succeed.
     * @throws \InvalidArgumentException If waiter timing is invalid.
     *
     * @see self::getThing()
     */
    public function waitUntilThingReady(
        GetThingInput $input,
        float $maxWaitTime,
        ?WaiterConfig $config = null
    ): WaiterResult;
}
