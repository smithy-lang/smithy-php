<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Serde\Support;

use Smithy\Client\Interceptor\AbstractInterceptor;

/**
 * Pass-through interceptor for measuring interceptor dispatch.
 */
final class PipelineBenchmarkInterceptor extends AbstractInterceptor
{
    public function interceptCalls(): bool
    {
        return true;
    }
}
