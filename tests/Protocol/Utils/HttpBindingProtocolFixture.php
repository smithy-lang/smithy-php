<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Utils;

use Smithy\Protocol\AbstractHttpBindingClientProtocol;

/**
 * Minimal JSON HTTP binding protocol for binding tests.
 */
final class HttpBindingProtocolFixture extends AbstractHttpBindingClientProtocol
{
    protected static string $defaultContentType = 'application/json';

    public function getId(): string
    {
        return 'smithy.tests#httpBinding';
    }
}
