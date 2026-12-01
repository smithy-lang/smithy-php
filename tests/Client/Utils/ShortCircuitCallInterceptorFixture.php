<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Utils;

use Smithy\Client\ClientInterface;
use Smithy\Client\Interceptor\{
    AbstractInterceptor,
    InputContext
};
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Tests\Client\Fake\FakeOutput;

/**
 * Call interceptor that returns its own output and records the client.
 */
final class ShortCircuitCallInterceptorFixture extends AbstractInterceptor
{
    public ?ClientInterface $client = null;

    public function interceptCalls(): bool
    {
        return true;
    }

    public function interceptCall(
        InputContext $ctx,
        callable $next
    ): SerializableStructInterface
    {
        $this->client = $ctx->client;

        return new FakeOutput('short-circuited');
    }
}
