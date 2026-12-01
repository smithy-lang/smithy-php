<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Utils;

use Smithy\Client\Interceptor\{
    AbstractInterceptor,
    OutputContext
};

/**
 * Interceptor that keeps the context of the first attempt.
 */
final class AttemptObserverFixture extends AbstractInterceptor
{
    public ?OutputContext $attempt = null;

    public function readAfterAttempt(
        OutputContext $ctx,
        ?\Throwable $error
    ): void
    {
        $this->attempt ??= $ctx;
    }
}
