<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Transport\Utils;

use Smithy\Core\Transport\MessageExchangeInterface;

/**
 * Message exchange for the test request and response types.
 */
final readonly class TestMessageExchange implements MessageExchangeInterface
{
    public function getRequestType(): string
    {
        return TestRequest::class;
    }

    public function getResponseType(): string
    {
        return TestResponse::class;
    }

    public function isCompatibleWith(
        MessageExchangeInterface $exchange
    ): bool
    {
        return $exchange->getRequestType() === $this->getRequestType()
            && $exchange->getResponseType() === $this->getResponseType();
    }
}
