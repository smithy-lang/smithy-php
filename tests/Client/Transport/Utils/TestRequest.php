<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Transport\Utils;

use Smithy\Core\Transport\TransportRequestInterface;

/**
 * Non-HTTP transport request carrying a string payload.
 */
final readonly class TestRequest implements TransportRequestInterface
{
    public function __construct(
        public string $payload,
        public ?string $endpoint = null
    ) {}
}
