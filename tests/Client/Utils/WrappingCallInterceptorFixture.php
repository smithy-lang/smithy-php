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
    CallContext,
    InputContext
};
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Tests\Client\Fake\FakeOutput;

/**
 * Call interceptor that returns a wrapped output and counts its
 * modify-before-call hooks.
 */
final class WrappingCallInterceptorFixture extends AbstractInterceptor
{
    public int $modifyCalls = 0;

    public function modifyBeforeCall(
        CallContext $ctx
    ): AbstractClientConfig
    {
        ++$this->modifyCalls;

        return $ctx->config;
    }

    public function interceptCalls(): bool
    {
        return true;
    }

    public function interceptCall(
        InputContext $ctx,
        callable $next
    ): SerializableStructInterface
    {
        return new FakeOutput('wrapped');
    }
}
