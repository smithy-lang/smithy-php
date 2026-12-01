<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Utils;

use Psr\Http\Message\ResponseInterface;
use Smithy\Protocol\HttpErrorDeserializer;

/**
 * Error deserializer for tests that only exercise request serialization.
 */
final class UnusedErrorDeserializerFixture extends HttpErrorDeserializer
{
    protected function parseError(
        ResponseInterface $response
    ): array
    {
        throw new \LogicException('Not used by this test.');
    }
}
