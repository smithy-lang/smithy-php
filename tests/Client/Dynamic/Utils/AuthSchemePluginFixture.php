<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Dynamic\Utils;

use Smithy\Client\AbstractClientConfig;
use Smithy\Client\Plugin\AbstractPlugin;
use Smithy\Tests\Client\Fake\TestAuthSchemeFixture;

/**
 * Plugin that adds one auth scheme and records the `Call` operation's
 * effective schemes seen while it configures.
 */
final class AuthSchemePluginFixture extends AbstractPlugin
{
    /** @var list<string>|null */
    public ?array $schemesDuringConfigure = null;

    public function __construct(
        private readonly string $schemeId
    ) {}

    public function configure(
        AbstractClientConfig $config
    ): AbstractClientConfig
    {
        $this->schemesDuringConfigure = $config->service
            ?->getOperation('Call')
            ?->getEffectiveAuthSchemes();

        return $config->withAddedAuthScheme(
            new TestAuthSchemeFixture($this->schemeId)
        );
    }
}
