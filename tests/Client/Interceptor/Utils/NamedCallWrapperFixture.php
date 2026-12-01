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
 * Call interceptor that records `<name>-before` and `<name>-after` around
 * the next step.
 */
final class NamedCallWrapperFixture extends AbstractInterceptor
{
    /**
     * @param \ArrayObject<int, string> $calls
     */
    public function __construct(
        private readonly string $name,
        private readonly \ArrayObject $calls
    ) {}

    public function interceptCalls(): bool
    {
        return true;
    }

    public function interceptCall(
        InputContext $ctx,
        callable $next
    ): SerializableStructInterface
    {
        $this->calls[] = "{$this->name}-before";

        try {
            return $next($ctx);
        } finally {
            $this->calls[] = "{$this->name}-after";
        }
    }
}
