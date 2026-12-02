<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Protocol\Aws;

use Psr\Http\Message\ResponseInterface;
use Smithy\Codec\AbstractCodec;
use Smithy\Core\Exception\ErrorFault;
use Smithy\Core\Shape\OperationInterface;

/**
 * Deserialize AWS JSON RPC errors.
 */
final class AwsJsonErrorDeserializer extends AbstractAwsErrorDeserializer
{
    /**
     * @param bool $awsQueryCompatible Read the exposed error code and fault
     *     from `x-amzn-query-error` when the response carries it.
     */
    public function __construct(
        AbstractCodec $codec,
        private readonly bool $awsQueryCompatible = false
    )
    {
        parent::__construct($codec);
    }

    /**
     * @return array{
     *     discriminator: ?string,
     *     message: string,
     *     body: string,
     *     requestId: ?string
     * }
     */
    protected function parseError(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();
        $envelope = JsonErrorEnvelopeParser::parse($body);

        // Prefer the header, then the body __type, then the body code.
        $rawType = $response->getHeaderLine('x-amzn-errortype');
        if ($rawType === '') {
            $candidate = $envelope['type'] ?? $envelope['code'];
            $rawType = \is_string($candidate) ? $candidate : 'Unknown';
        }

        $requestId = $response->getHeaderLine('x-amzn-requestid');
        if ($requestId === '') {
            $requestId = $response->getHeaderLine('x-amz-request-id');
        }

        return [
            'discriminator' =>
                JsonErrorEnvelopeParser::normalizeErrorType($rawType),
            'message' => $envelope['message'],
            'body' => $body,
            'requestId' => $requestId !== '' ? $requestId : null
        ];
    }

    protected function resolveFault(ResponseInterface $response): ErrorFault
    {
        return $this->queryError($response)->fault
            ?? parent::resolveFault($response);
    }

    // shortcut: a modeled error built by fromMembers() keeps the fault of its
    // @error trait, so only the exposed code follows x-amzn-query-error here.
    protected function decorateModeledError(
        \Throwable $error,
        OperationInterface $operation,
        ResponseInterface $response,
        ?string $discriminator,
        string $message,
        ?string $requestId
    ): \Throwable
    {
        return parent::decorateModeledError(
            $error,
            $operation,
            $response,
            $this->queryError($response)->code ?? $discriminator,
            $message,
            $requestId
        );
    }

    protected function createUnmodeledError(
        OperationInterface $operation,
        ResponseInterface $response,
        ?string $discriminator,
        string $message,
        ?string $requestId,
        ?\Throwable $previous = null
    ): \Throwable
    {
        return parent::createUnmodeledError(
            $operation,
            $response,
            $this->queryError($response)->code ?? $discriminator,
            $message,
            $requestId,
            $previous
        );
    }

    private function queryError(
        ResponseInterface $response
    ): ?AwsQueryCompatibleError
    {
        return $this->awsQueryCompatible
            ? AwsQueryCompatibleError::fromResponse($response)
            : null;
    }
}
