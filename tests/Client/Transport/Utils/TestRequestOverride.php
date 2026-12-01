<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Transport\Utils;

use Smithy\Core\Transport\{
    TransportInterface,
    TransportOptionsInterface,
    TransportRequestInterface,
    TransportRequestOverrideInterface
};

/**
 * Request override that appends its value to the payload.
 */
final readonly class TestRequestOverride implements
    TransportRequestOverrideInterface
{
    public function __construct(
        private string $value
    ) {}

    public function resolveOptions(
        TransportInterface $transport
    ): TransportOptionsInterface
    {
        return new TestOptions($this->value);
    }

    public function applyToRequest(
        TransportRequestInterface $request
    ): TransportRequestInterface
    {
        \assert($request instanceof TestRequest);

        return new TestRequest(
            $request->payload . ':' . $this->value,
            $request->endpoint
        );
    }
}
