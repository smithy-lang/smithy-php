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
use Smithy\Core\Shape\OperationInterface;

/**
 * Interceptor that applies to no operation and fails if a hook runs.
 */
final class NonApplyingInterceptorFixture extends AbstractInterceptor
{
    public function appliesTo(OperationInterface $operation): bool
    {
        return false;
    }

    public function readBeforeExecution(InputContext $ctx): void
    {
        throw new \LogicException('Hook must not run.');
    }
}
