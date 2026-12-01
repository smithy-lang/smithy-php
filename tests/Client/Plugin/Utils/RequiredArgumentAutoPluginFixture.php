<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Plugin\Utils;

use Smithy\Client\AbstractClientConfig;
use Smithy\Client\Plugin\{
    AbstractPlugin,
    AutoPluginInterface
};

/**
 * Automatic plugin whose constructor needs an argument, so the registry
 * cannot build it.
 */
final class RequiredArgumentAutoPluginFixture extends AbstractPlugin implements
    AutoPluginInterface
{
    public function __construct(
        public readonly string $required
    ) {}

    public function configure(
        AbstractClientConfig $config
    ): AbstractClientConfig
    {
        return $config;
    }
}
