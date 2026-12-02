<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Protocol\Utils;

use Smithy\Core\Endpoint\Endpoint;
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Core\Shape\{
    OperationInterface,
    ServiceInterface
};
use Smithy\Core\Transport\{
    MessageExchangeInterface,
    TransportRequestInterface,
    TransportResponseInterface
};
use Smithy\Http\Message\HttpMessageExchange;
use Smithy\Protocol\ClientProtocolInterface;

/**
 * Protocol that records the service it was built for.
 */
class ServiceProtocolFixture implements ClientProtocolInterface
{
    public const ID = 'example#protocol';

    public function __construct(public readonly ServiceInterface $service) {}

    public function getId(): string
    {
        return static::ID;
    }

    public function getMessageExchange(): MessageExchangeInterface
    {
        return HttpMessageExchange::instance();
    }

    public function serializeRequest(
        OperationInterface $operation,
        SerializableStructInterface $input
    ): TransportRequestInterface
    {
        throw new \LogicException('Not used.');
    }

    public function setServiceEndpoint(
        TransportRequestInterface $request,
        Endpoint $endpoint
    ): TransportRequestInterface
    {
        throw new \LogicException('Not used.');
    }

    public function deserializeResponse(
        OperationInterface $operation,
        TransportResponseInterface $response
    ): SerializableStructInterface
    {
        throw new \LogicException('Not used.');
    }
}
