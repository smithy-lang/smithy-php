<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Utils;

use Smithy\Client\AbstractClientConfig;
use Smithy\Client\Interceptor\{
    AbstractInterceptor,
    CallContext
};
use Smithy\Tests\Client\Fake\FakeProtocol;

/**
 * Interceptor that switches the call to the given protocol.
 */
final class ProtocolSwitchingInterceptorFixture extends AbstractInterceptor
{
    public function __construct(
        private readonly FakeProtocol $protocol
    ) {}

    public function modifyBeforeCall(
        CallContext $ctx
    ): AbstractClientConfig
    {
        return $ctx->config->withProtocol($this->protocol);
    }
}
