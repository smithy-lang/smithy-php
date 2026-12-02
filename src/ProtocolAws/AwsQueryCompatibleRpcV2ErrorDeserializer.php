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
use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\OperationInterface;
use Smithy\Protocol\RpcV2\RpcV2ErrorDeserializer;

/**
 * Deserialize RPC v2 errors of AWS services.
 *
 * Errors expose AWS error metadata. A query-compatible service sends its error
 * code and fault in `x-amzn-query-error`. Other errors expose the shape name
 * of their error type as the code.
 */
final class AwsQueryCompatibleRpcV2ErrorDeserializer extends RpcV2ErrorDeserializer
{
    /**
     * @param bool $awsQueryCompatible Read the exposed error code and fault
     *     from `x-amzn-query-error` when the response carries it.
     */
    public function __construct(
        AbstractCodec $codec,
        string $protocolHeaderValue,
        private readonly bool $awsQueryCompatible = false
    )
    {
        parent::__construct($codec, $protocolHeaderValue);
    }

    protected function resolveFault(ResponseInterface $response): ErrorFault
    {
        return $this->queryError($response)->fault
            ?? parent::resolveFault($response);
    }

    protected function createDocumentError(
        Schema $schema,
        array $members,
        string $message,
        ErrorFault $fault
    ): \Throwable
    {
        return new AwsDocumentException($schema, $members, $message, $fault);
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
        if ($error instanceof AwsErrorInterface) {
            $error->setAwsErrorMetadata(
                self::defaultMessage($response, $discriminator, $message),
                $this->exposedCode($response, $discriminator),
                $requestId,
                $response->getStatusCode()
            );
        }

        return $error;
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
        $errorClass = $operation->getServiceExceptionClass();
        if (!\is_a($errorClass, AwsErrorInterface::class, true)) {
            return parent::createUnmodeledError(
                $operation,
                $response,
                $discriminator,
                $message,
                $requestId,
                $previous
            );
        }

        return $errorClass::fromAwsError(
            message: self::defaultMessage($response, $discriminator, $message),
            fault: $this->resolveFault($response),
            previous: $previous,
            awsErrorCode: $this->exposedCode($response, $discriminator),
            requestId: $requestId,
            httpStatusCode: $response->getStatusCode()
        );
    }

    /**
     * Return the header code, or the shape name of the error type.
     */
    private function exposedCode(
        ResponseInterface $response,
        ?string $discriminator
    ): ?string
    {
        $code = $this->queryError($response)?->code;
        if ($code !== null || $discriminator === null) {
            return $code;
        }

        $separator = \strrpos($discriminator, '#');

        return $separator === false
            ? $discriminator
            : \substr($discriminator, $separator + 1);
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
