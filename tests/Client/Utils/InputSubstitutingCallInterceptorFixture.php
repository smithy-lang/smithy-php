<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Utils;

use Smithy\Client\Interceptor\{
    AbstractInterceptor,
    InputContext
};
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Tests\Client\Fake\FakeInput;

/**
 * Call interceptor that replaces the input before calling the next step.
 */
final class InputSubstitutingCallInterceptorFixture extends AbstractInterceptor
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
        return $next(
            $ctx->withInput(new FakeInput('substituted'))
        );
    }
}
