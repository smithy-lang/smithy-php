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

/**
 * Non-HTTP transport that records requests and can fail first attempts.
 */
final class TestTransport implements TransportInterface
{
    public ?TestRequest $request = null;

    public int $sendCalls = 0;

    public int $prepareCalls = 0;

    public ?TestRequest $retryRequest = null;

    public ?TestResponse $retryResponse = null;

    public ?\Throwable $retryError = null;

    public ?TransportOptionsInterface $options = null;

    public function __construct(
        private int $failuresRemaining = 0
    ) {}

    public function getMessageExchange(): MessageExchangeInterface
    {
        return new TestMessageExchange();
    }

    public function getDefaultOptions(): ?TransportOptionsInterface
    {
        return null;
    }

    public function send(
        TransportRequestInterface $request,
        TransportContext $context
    ): TransportResponseInterface
    {
        \assert($request instanceof TestRequest);
        ++$this->sendCalls;
        $this->request = $request;
        $this->options = $context->options;
        if ($this->failuresRemaining > 0) {
            --$this->failuresRemaining;
            throw new \RuntimeException('first attempt failed');
        }

        return new TestResponse('output:' . $request->payload);
    }

    public function prepareRequestForRetry(
        TransportRequestInterface $request,
        ?TransportResponseInterface $response,
        TransportContext $context,
        \Throwable $error
    ): bool
    {
        \assert($request instanceof TestRequest);
        \assert($response === null || $response instanceof TestResponse);
        ++$this->prepareCalls;
        $this->retryRequest = $request;
        $this->retryResponse = $response;
        $this->retryError = $error;

        return true;
    }
}
