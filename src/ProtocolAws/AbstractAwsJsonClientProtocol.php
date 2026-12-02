<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Protocol\Aws;

use Smithy\Core\Endpoint\Endpoint;
use Smithy\Core\Transport\{
    MessageExchangeInterface,
    TransportRequestInterface,
    TransportResponseInterface
};
use Smithy\Codec\Json\{
    JsonCodec,
    JsonCodecSettings
};
use Smithy\Core\Serde\{
    Schema,
    SerializableStructInterface,
    TimestampFormat
};
use Smithy\Core\Shape\{
    OperationInterface,
    ServiceInterface
};
use Smithy\Http\Message\{
    HttpMessageExchange,
    HttpTransportRequest,
    HttpTransportResponse,
    Request
};
use Smithy\Protocol\ClientProtocolInterface;
use Smithy\Protocol\Utils\{
    ComponentUri,
    ResponseBody,
    ServiceEndpoint
};

/**
 * Implement shared AWS JSON RPC request and response behavior.
 */
abstract class AbstractAwsJsonClientProtocol implements ClientProtocolInterface
{
    protected const HEADER_CONTENT_LENGTH = 'content-length';
    protected const HEADER_CONTENT_TYPE = 'content-type';
    protected const HEADER_X_AMZ_TARGET = 'x-amz-target';

    protected static string $contentType;

    protected readonly JsonCodec $codec;
    private readonly string $targetPrefix;
    private readonly bool $awsQueryCompatible;
    private readonly AwsJsonErrorDeserializer $errorDeserializer;
    /** @var array<string, string> X-Amz-Target values by runtime identity. */
    private array $targetByOperation = [];
    /**
     * Output schema and members template by runtime identity.
     *
     * @var array<string, array{0: Schema, 1: array<int, mixed>}>
     */
    private array $outputByOperation = [];

    /**
     * Create an AWS JSON protocol for `$service`.
     *
     * A service marked `aws.protocols#awsQueryCompatible` gets
     * `x-amzn-query-mode: true` on requests, and its errors take their code
     * and fault from `x-amzn-query-error`.
     *
     * @param string|null $targetPrefix `X-Amz-Target` prefix. Defaults to the
     *     service shape name.
     */
    public function __construct(
        ServiceInterface $service,
        ?string $targetPrefix = null
    )
    {
        if ($targetPrefix === '') {
            throw new \InvalidArgumentException(
                'AWS JSON target prefix must not be empty.'
            );
        }

        $serviceId = $service->getId();
        $separator = \strrpos($serviceId, '#');
        $this->targetPrefix = $targetPrefix ?? (
            $separator === false
                ? $serviceId
                : \substr($serviceId, $separator + 1)
        );
        $this->awsQueryCompatible = AwsQueryCompatibleError::appliesTo(
            $service
        );
        $this->codec = new JsonCodec(new JsonCodecSettings(
            defaultTimestampFormat: TimestampFormat::EpochSeconds,
            honorJsonName: false
        ));
        $this->errorDeserializer = new AwsJsonErrorDeserializer(
            $this->codec,
            $this->awsQueryCompatible
        );
    }

    /** @inheritDoc */
    public function getMessageExchange(): MessageExchangeInterface
    {
        return HttpMessageExchange::instance();
    }

    public function serializeRequest(
        OperationInterface $operation,
        SerializableStructInterface $input
    ): TransportRequestInterface
    {
        $serializer = $this->codec->acquireSerializer();
        try {
            $input->serialize($serializer, 0);
            $body = $serializer->flush();
        } finally {
            $this->codec->releaseSerializer($serializer);
        }

        if ($body === '' || $body === 'null') {
            $body = '{}';
        }

        $target = $this->targetByOperation[$operation->getRuntimeIdentity()]
            ??= $this->resolveRequestTarget($operation);
        $headers = [
            self::HEADER_CONTENT_TYPE => [
                'Content-Type',
                [static::$contentType]
            ],
            self::HEADER_CONTENT_LENGTH => [
                'Content-Length',
                [(string) \strlen($body)]
            ],
            self::HEADER_X_AMZ_TARGET => [
                'X-Amz-Target',
                [$target]
            ]
        ];

        if ($this->awsQueryCompatible) {
            $headers[AwsQueryCompatibleError::MODE_HEADER] = [
                'x-amzn-query-mode',
                ['true']
            ];
        }

        return new HttpTransportRequest(
            Request::fromNormalized(
                'POST',
                new ComponentUri(scheme: '', host: '', path: '/'),
                $headers,
                $body
            )
        );
    }

    public function setServiceEndpoint(
        TransportRequestInterface $request,
        Endpoint $endpoint
    ): TransportRequestInterface
    {
        return ServiceEndpoint::apply($request, $endpoint);
    }

    public function deserializeResponse(
        OperationInterface $operation,
        TransportResponseInterface $response
    ): SerializableStructInterface
    {
        $response = HttpTransportResponse::expect($response)->response;
        if ($response->getStatusCode() >= 300) {
            throw $this->errorDeserializer->deserialize(
                $operation,
                $response
            );
        }

        [$schema, $members] = $this->outputByOperation[
            $operation->getRuntimeIdentity()
        ] ??= $this->resolveOutput($operation);
        if ($members !== [] && ResponseBody::hasContent($response)) {
            $this->codec->createDeserializer($response->getBody())
                ->deserialize($schema, $members);
        }

        return $operation->createOutput($members);
    }

    /**
     * @return array{0: Schema, 1: array<int, mixed>}
     */
    private function resolveOutput(OperationInterface $operation): array
    {
        $schema = $operation->getOutputSchema()->resolveTarget();

        return [$schema, $this->codec->createMembersBuffer($schema)];
    }

    private function resolveRequestTarget(
        OperationInterface $operation
    ): string
    {
        $target = $operation->getRequestTarget();
        if ($target !== null && $target !== '') {
            return $target;
        }

        return $this->targetPrefix . '.' . $operation->getName();
    }
}
