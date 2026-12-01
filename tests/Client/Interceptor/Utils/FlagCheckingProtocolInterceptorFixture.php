<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Interceptor\Utils;

use PHPUnit\Framework\Assert;
use Smithy\Client\AbstractClientConfig;
use Smithy\Client\Interceptor\{
    AbstractInterceptor,
    CallContext
};
use Smithy\Tests\Client\Fake\FakeProtocol;

/**
 * Interceptor that checks the `first` context flag, then switches the
 * call to the given protocol.
 */
final class FlagCheckingProtocolInterceptorFixture extends AbstractInterceptor
{
    public function __construct(
        private readonly FakeProtocol $protocol
    ) {}

    public function modifyBeforeCall(
        CallContext $ctx
    ): AbstractClientConfig
    {
        Assert::assertTrue($ctx->config->context['first']);

        return $ctx->config->withProtocol($this->protocol);
    }
}
