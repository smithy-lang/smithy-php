<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Protocol\Aws;

use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Core\Shape\{
    OperationInterface,
    ServiceInterface
};
use Smithy\Core\Transport\TransportRequestInterface;
use Smithy\Http\Message\HttpTransportRequest;
use Smithy\Protocol\RpcV2\RpcV2CborClientProtocol;

/**
 * AWS flavor of the Smithy `rpcv2Cbor` protocol.
 *
 * It shares the ID of {@see RpcV2CborClientProtocol}, so a registry that holds this
 * class serves AWS services. A service marked
 * `aws.protocols#awsQueryCompatible` gets `x-amzn-query-mode: true` on
 * requests, and its errors take their code and fault from the
 * `x-amzn-query-error` response header.
 */
final class AwsRpcV2CborClientProtocol extends RpcV2CborClientProtocol
{
    private readonly bool $awsQueryCompatible;

    /**
     * Create the protocol for `$service`.
     */
    public function __construct(ServiceInterface $service)
    {
        $awsQueryCompatible = AwsQueryCompatibleError::appliesTo($service);
        parent::__construct(
            $service,
            new AwsQueryCompatibleRpcV2ErrorDeserializer(
                static::createCodec(),
                static::$protocolHeaderValue,
                $awsQueryCompatible
            )
        );
        $this->awsQueryCompatible = $awsQueryCompatible;
    }

    public function serializeRequest(
        OperationInterface $operation,
        SerializableStructInterface $input
    ): TransportRequestInterface
    {
        $request = parent::serializeRequest($operation, $input);
        if (!$this->awsQueryCompatible) {
            return $request;
        }

        return new HttpTransportRequest(
            HttpTransportRequest::expect($request)->request->withHeader(
                AwsQueryCompatibleError::MODE_HEADER,
                'true'
            )
        );
    }
}
