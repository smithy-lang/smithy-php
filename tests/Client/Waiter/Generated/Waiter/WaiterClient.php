<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Waiter\Generated\Waiter;

use Smithy\Client\AbstractClient;
use Smithy\Client\ClientConfig;
use Smithy\Client\Plugin\PluginCollection;
use Smithy\Client\RequestOverrideConfig;
use Smithy\Client\Waiter\WaiterConfig;
use Smithy\Client\Waiter\WaiterFailureException;
use Smithy\Client\Waiter\WaiterResult;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Input\GetThingInput;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Operation\GetThingOperation;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Output\GetThingOutput;

/**
 * Client for the Waiter service.
 *
 * Emitted by ClientGenerator. Every operation method is a thin
 * typed wrapper around AbstractClient::executeOperation().
 * the pipeline, retry loop, endpoint resolver, signer, and
 * transport all live on the base class.
 */
final class WaiterClient extends AbstractClient implements WaiterClientInterface
{
    public function __construct(
        ClientConfig $config,
        PluginCollection $plugins = new PluginCollection()
    )
    {
        parent::__construct(
            $config->withService(WaiterService::instance()),
            $plugins
        );
    }

    public function getThing(GetThingInput $input, ?RequestOverrideConfig $overrides = null): GetThingOutput
    {
        /** @var GetThingOutput */
        return $this->executeOperation(
            GetThingOperation::instance(),
            $input,
            $overrides
        );
    }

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
    ): WaiterResult
    {
        return $this->createWaiter(
            GetThingOperation::instance(),
            'ThingReady',
            $config
        )->wait($input, $maxWaitTime);
    }
}
