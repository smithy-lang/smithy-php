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
use Smithy\Protocol\{
    ProtocolInterface,
    RpcV2\RpcV2CborProtocol,
    ServiceAwareProtocolInterface
};

/**
 * Protocol that returns a marked copy of itself for every service.
 */
final class ServiceAwareProtocolFixture implements
    ServiceAwareProtocolInterface
{
    public function __construct(
        private readonly string $id,
        public readonly bool $forService = false
    ) {}

    public function forService(ServiceInterface $service): ProtocolInterface
    {
        return new self($this->id, true);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getMessageExchange(): MessageExchangeInterface
    {
        return (new RpcV2CborProtocol())->getMessageExchange();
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
