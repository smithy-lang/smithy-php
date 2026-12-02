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
use Smithy\Protocol\RpcV2\RpcV2CborProtocol;

/**
 * Implement the Smithy `rpcv2Cbor` protocol for AWS services.
 *
 * It shares the ID of {@see RpcV2CborProtocol}, so a client registry that
 * holds this class serves AWS services. AWS errors expose their AWS error
 * metadata. A service marked `aws.protocols#awsQueryCompatible` gets
 * `x-amzn-query-mode: true` on requests, and its errors take their code and
 * fault from `x-amzn-query-error`.
 */
final class AwsQueryCompatibleRpcV2CborProtocol extends RpcV2CborProtocol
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
