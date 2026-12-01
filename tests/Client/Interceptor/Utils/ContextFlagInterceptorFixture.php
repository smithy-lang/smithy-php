<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Interceptor\Utils;

use Smithy\Client\AbstractClientConfig;
use Smithy\Client\Interceptor\{
    AbstractInterceptor,
    CallContext
};

/**
 * Interceptor that sets the `first` context flag before the call.
 */
final class ContextFlagInterceptorFixture extends AbstractInterceptor
{
    public function modifyBeforeCall(
        CallContext $ctx
    ): AbstractClientConfig
    {
        return $ctx->config->withContext('first', true);
    }
}
