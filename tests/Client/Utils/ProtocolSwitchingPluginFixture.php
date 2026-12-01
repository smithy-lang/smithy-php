<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Utils;

use Smithy\Client\AbstractClientConfig;
use Smithy\Client\Plugin\AbstractPlugin;
use Smithy\Tests\Client\Fake\FakeProtocol;

/**
 * Plugin that switches the client to the given protocol.
 */
final class ProtocolSwitchingPluginFixture extends AbstractPlugin
{
    public function __construct(
        private readonly FakeProtocol $protocol
    ) {}

    public function configure(
        AbstractClientConfig $config
    ): AbstractClientConfig
    {
        return $config->withProtocol($this->protocol);
    }
}
