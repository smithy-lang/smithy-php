<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Protocol\Aws;

use Psr\Http\Message\ResponseInterface;

/**
 * Read the AWS error metadata that a response carries in its headers.
 *
 * @internal Shared by the AWS error deserializers.
 */
trait AwsErrorHeadersTrait
{
    /**
     * Parse the `x-amz-retry-after` header (milliseconds) into seconds.
     *
     * This is the only header AWS services use for a retry hint, so it is
     * the only one read. Returns null when it is absent or not numeric.
     */
    private static function parseRetryAfter(
        ResponseInterface $response
    ): ?float
    {
        $amzMillis = $response->getHeaderLine('x-amz-retry-after');
        if ($amzMillis !== '' && \is_numeric($amzMillis)) {
            return (float) $amzMillis / 1000.0;
        }

        return null;
    }

    /**
     * Read the request ID from the `x-amzn-requestid` or `x-amz-request-id`
     * header. Returns null when both are absent.
     */
    private static function headerRequestId(
        ResponseInterface $response
    ): ?string
    {
        $requestId = $response->getHeaderLine('x-amzn-requestid');
        if ($requestId === '') {
            $requestId = $response->getHeaderLine('x-amz-request-id');
        }

        return $requestId !== '' ? $requestId : null;
    }
}
