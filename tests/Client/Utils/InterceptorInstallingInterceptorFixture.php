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

/**
 * Interceptor that adds another interceptor before the call runs.
 */
final class InterceptorInstallingInterceptorFixture extends AbstractInterceptor
{
    public function __construct(
        private readonly AbstractInterceptor $wrapper
    ) {}

    public function modifyBeforeCall(
        CallContext $ctx
    ): AbstractClientConfig
    {
        return $ctx->config->withInterceptor($this->wrapper);
    }
}
