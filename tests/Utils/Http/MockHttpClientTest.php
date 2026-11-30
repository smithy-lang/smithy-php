<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Utils\Http;

use PHPUnit\Framework\TestCase;
use Smithy\Http\Message\{Request, Response};

final class MockHttpClientTest extends TestCase
{
    public function testFallbackResponseBodyReadsFromTheStartOnEverySend(): void
    {
        $http = (new MockHttpClient())->fallbackResponse('payload');
        $request = new Request('GET', 'https://example.com');

        $first = $http->sendRequest($request)->getBody()->getContents();
        $second = $http->sendRequest($request)->getBody()->getContents();

        self::assertSame('payload', $first);
        self::assertSame('payload', $second);
    }

    public function testRequeuedResponseBodyReadsFromTheStartOnEverySend(): void
    {
        $response = new Response(200, [], 'payload');
        $http = (new MockHttpClient())
            ->queueResponse($response)
            ->queueResponse($response);
        $request = new Request('GET', 'https://example.com');

        $first = $http->sendRequest($request)->getBody()->getContents();
        $second = $http->sendRequest($request)->getBody()->getContents();

        self::assertSame('payload', $first);
        self::assertSame('payload', $second);
    }

    public function testQueuedResponsesAreServedBeforeTheFallback(): void
    {
        $http = (new MockHttpClient())
            ->queueResponse('queued')
            ->fallbackResponse('fallback');
        $request = new Request('GET', 'https://example.com');

        self::assertSame(
            'queued',
            (string) $http->sendRequest($request)->getBody()
        );
        self::assertSame(
            'fallback',
            (string) $http->sendRequest($request)->getBody()
        );
        self::assertSame(2, $http->sendCallCount);
    }
}
