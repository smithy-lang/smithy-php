<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Transport\Utils;

use Smithy\Core\Transport\{
    MessageExchangeInterface,
    TransportContext,
    TransportInterface,
    TransportOptionsInterface,
    TransportRequestInterface,
    TransportResponseInterface
};
use Smithy\Http\Message\HttpMessageExchange;

/**
 * HTTP-compatible transport that only reports its default options.
 */
final readonly class TestHttpTransport implements TransportInterface
{
    public function __construct(
        private ?TransportOptionsInterface $defaultOptions = null
    ) {}

    public function getMessageExchange(): MessageExchangeInterface
    {
        return HttpMessageExchange::instance();
    }

    public function getDefaultOptions(): ?TransportOptionsInterface
    {
        return $this->defaultOptions;
    }

    public function send(
        TransportRequestInterface $request,
        TransportContext $context
    ): TransportResponseInterface
    {
        throw new \LogicException('Not used by this test fixture.');
    }

    public function prepareRequestForRetry(
        TransportRequestInterface $request,
        ?TransportResponseInterface $response,
        TransportContext $context,
        \Throwable $error
    ): bool
    {
        return false;
    }
}
