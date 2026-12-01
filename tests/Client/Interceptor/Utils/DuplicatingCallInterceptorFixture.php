<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Interceptor\Utils;

use Smithy\Client\Interceptor\{
    AbstractInterceptor,
    InputContext
};
use Smithy\Core\Serde\SerializableStructInterface;

/**
 * Call interceptor that runs the next step twice.
 */
final class DuplicatingCallInterceptorFixture extends AbstractInterceptor
{
    public function interceptCalls(): bool
    {
        return true;
    }

    public function interceptCall(
        InputContext $ctx,
        callable $next
    ): SerializableStructInterface
    {
        $next($ctx);

        return $next($ctx);
    }
}
