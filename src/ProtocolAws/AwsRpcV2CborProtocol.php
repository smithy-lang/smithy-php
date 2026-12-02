<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Protocol\Aws;

use Smithy\Codec\Cbor\CborCodec;
use Smithy\Codec\Cbor\CborCodecSettings;
use Smithy\Core\Serde\{
    SerializableStructInterface,
    TimestampFormat
};
use Smithy\Core\Shape\{
    OperationInterface,
    ServiceInterface
};
use Smithy\Core\Transport\TransportRequestInterface;
use Smithy\Http\Message\HttpTransportRequest;
use Smithy\Protocol\{
    ProtocolInterface,
    RpcV2\AbstractRpcV2Protocol,
    RpcV2\RpcV2CborProtocol,
    ServiceAwareProtocolInterface
};

/**
 * Implement the Smithy `rpcv2Cbor` protocol for AWS services.
 *
 * It shares the ID of {@see RpcV2CborProtocol}, so a client registry that
 * holds this class serves AWS services. AWS errors expose their AWS error
 * metadata. Services marked `awsQueryCompatible` send `x-amzn-query-mode`
 * and report error codes and faults in `x-amzn-query-error`.
 */
final class AwsRpcV2CborProtocol extends AbstractRpcV2Protocol implements
    ServiceAwareProtocolInterface
{
    public const ID = RpcV2CborProtocol::ID;

    /**
     * @var string Smithy-Protocol header value for RPC v2 CBOR.
     */
    protected static string $protocolHeaderValue = 'rpc-v2-cbor';
    /**
     * @var string Buffered RPC v2 CBOR media type.
     */
    protected static string $mediaType = 'application/cbor';

    /**
     * @param bool $awsQueryCompatible Send `x-amzn-query-mode: true` and read
     *     error codes and faults from `x-amzn-query-error`. The client turns
     *     this on for services marked `awsQueryCompatible`.
     */
    public function __construct(
        private readonly bool $awsQueryCompatible = false
    )
    {
        $codec = new CborCodec(new CborCodecSettings(
            defaultTimestampFormat: TimestampFormat::EpochSeconds,
            honorTimestampFormatTrait: false
        ));

        parent::__construct(
            $codec,
            new AwsRpcV2ErrorDeserializer(
                $codec,
                static::$protocolHeaderValue,
                $awsQueryCompatible
            )
        );
    }

    public function getId(): string
    {
        return self::ID;
    }

    /**
     * Return a query-compatible copy for services marked
     * `awsQueryCompatible`.
     */
    public function forService(ServiceInterface $service): ProtocolInterface
    {
        if ($this->awsQueryCompatible
            || !QueryCompatibleError::appliesTo($service)
        ) {
            return $this;
        }

        return new self(true);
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
                QueryCompatibleError::MODE_HEADER,
                'true'
            )
        );
    }
}
