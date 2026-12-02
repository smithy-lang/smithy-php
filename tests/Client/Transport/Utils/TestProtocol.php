<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Transport\Utils;

use Smithy\Core\Endpoint\Endpoint;
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Core\Shape\OperationInterface;
use Smithy\Core\Transport\{
    MessageExchangeInterface,
    TransportRequestInterface,
    TransportResponseInterface
};
use Smithy\Protocol\ClientProtocolInterface;
use Smithy\Tests\Client\Fake\{
    FakeInput,
    FakeOutput
};

/**
 * Protocol that uses the non-HTTP test message exchange.
 */
final class TestProtocol implements ClientProtocolInterface
{
    public function getId(): string
    {
        return 'smithy.tests#transportProtocol';
    }

    public function getMessageExchange(): MessageExchangeInterface
    {
        return new TestMessageExchange();
    }

    public function serializeRequest(
        OperationInterface $operation,
        SerializableStructInterface $input
    ): TransportRequestInterface
    {
        \assert($input instanceof FakeInput);

        return new TestRequest('input:' . $input->value);
    }

    public function setServiceEndpoint(
        TransportRequestInterface $request,
        Endpoint $endpoint
    ): TransportRequestInterface
    {
        \assert($request instanceof TestRequest);

        return new TestRequest($request->payload, $endpoint->url);
    }

    public function deserializeResponse(
        OperationInterface $operation,
        TransportResponseInterface $response
    ): SerializableStructInterface
    {
        \assert($response instanceof TestResponse);

        return new FakeOutput($response->payload);
    }
}
