<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Transport\Utils;

use Smithy\Core\Transport\TransportOptionsInterface;

/**
 * Transport options carrying one string value.
 */
final readonly class TestOptions implements TransportOptionsInterface
{
    public function __construct(
        public string $value
    ) {}
}
