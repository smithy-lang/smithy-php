<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Utils;

use Smithy\Client\AbstractClientConfig;
use Smithy\Client\Plugin\AbstractPlugin;
use Smithy\Core\Shape\ServiceInterface;

/**
 * Plugin that records the service it sees while it configures.
 */
final class ServiceObservingPluginFixture extends AbstractPlugin
{
    /**
     * @param \ArrayObject<string, ?ServiceInterface> $observed
     */
    public function __construct(
        private readonly \ArrayObject $observed
    ) {}

    public function configure(
        AbstractClientConfig $config
    ): AbstractClientConfig
    {
        $this->observed['service'] = $config->service;

        return $config;
    }
}
