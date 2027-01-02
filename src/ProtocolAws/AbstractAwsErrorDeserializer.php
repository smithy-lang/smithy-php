<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Protocol\Aws;

use Psr\Http\Message\ResponseInterface;
use Smithy\Core\Exception\ApiException;
use Smithy\Core\Exception\ErrorFault;
use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\OperationInterface;
use Smithy\Http\Message\Response;
use Smithy\Protocol\HttpErrorDeserializer;

/**
 * Create AWS errors containing AWS response metadata.
 *
 * Unmodeled errors are built with {@see AwsErrorInterface::fromAwsError()};
 * modeled errors implementing {@see AwsErrorInterface} receive the same
 * metadata through {@see AwsErrorInterface::setAwsErrorMetadata()}.
 */
abstract class AbstractAwsErrorDeserializer extends HttpErrorDeserializer
{
    use AwsErrorHeadersTrait;

    /** @inheritDoc */
    protected function createDocumentError(
        Schema $schema,
        array $members,
        string $message,
        ErrorFault $fault
    ): \Throwable
    {
        return new AwsDocumentException($schema, $members, $message, $fault);
    }

    protected function decorateModeledError(
        \Throwable $error,
        OperationInterface $operation,
        ResponseInterface $response,
        ?string $discriminator,
        string $message,
        ?string $requestId
    ): \Throwable
    {
        if (!$error instanceof AwsErrorInterface) {
            return $error;
        }

        $error->setAwsErrorMetadata(
            self::defaultMessage($response, $discriminator, $message),
            $discriminator,
            $requestId ?? self::headerRequestId($response),
            $response->getStatusCode()
        );
        $retryAfter = self::parseRetryAfter($response);
        if ($retryAfter !== null) {
            $error->setRetryAfter($retryAfter);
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
        if ($errorClass === ApiException::class) {
            $errorClass = AwsProtocolException::class;
        }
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

        $error = $errorClass::fromAwsError(
            message: self::defaultMessage($response, $discriminator, $message),
            fault: $this->resolveFault($response),
            previous: $previous,
            awsErrorCode: $discriminator,
            requestId: $requestId ?? self::headerRequestId($response),
            httpStatusCode: $response->getStatusCode()
        );
        $retryAfter = self::parseRetryAfter($response);
        if ($retryAfter !== null) {
            $error->setRetryAfter($retryAfter);
        }

        return $error;
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    final protected static function normalizeHeaders(
        ResponseInterface $response
    ): array
    {
        if ($response instanceof Response) {
            return $response->getRawHeaders();
        }

        $normalized = [];
        foreach ($response->getHeaders() as $name => $values) {
            $normalized[\strtolower($name)] = [
                $name,
                \array_values($values)
            ];
        }

        return $normalized;
    }
}
