<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Transport\Utils;

use Smithy\Client\Interceptor\{
    AbstractInterceptor,
    OutputContext,
    RequestContext,
    ResponseContext
};
use Smithy\Core\Transport\{
    TransportRequestInterface,
    TransportResponseInterface
};

/**
 * Interceptor that records each hook and tags the payload it modifies.
 */
final class TestInterceptor extends AbstractInterceptor
{
    /** @var list<string> */
    public array $events = [];

    public function readAfterSerialization(RequestContext $ctx): void
    {
        \assert($ctx->request instanceof TestRequest);
        $this->events[] = 'after-serialization:' . $ctx->request->payload;
    }

    public function modifyBeforeRetryLoop(
        RequestContext $ctx
    ): TransportRequestInterface
    {
        \assert($ctx->request instanceof TestRequest);
        $this->events[] = 'before-retry-loop:' . $ctx->request->payload;

        return new TestRequest(
            $ctx->request->payload . ':retry-loop',
            $ctx->request->endpoint
        );
    }

    public function readBeforeAttempt(RequestContext $ctx): void
    {
        \assert($ctx->request instanceof TestRequest);
        $this->events[] = 'before-attempt:' . $ctx->request->payload;
    }

    public function modifyBeforeTransmit(
        RequestContext $ctx
    ): TransportRequestInterface
    {
        \assert($ctx->request instanceof TestRequest);
        $this->events[] = 'before-transmit:' . $ctx->request->payload;

        return new TestRequest(
            $ctx->request->payload . ':transmit',
            $ctx->request->endpoint
        );
    }

    public function readAfterTransmit(ResponseContext $ctx): void
    {
        \assert($ctx->response instanceof TestResponse);
        $this->events[] = 'after-transmit:' . $ctx->response->payload;
    }

    public function modifyBeforeDeserialization(
        ResponseContext $ctx
    ): TransportResponseInterface
    {
        \assert($ctx->response instanceof TestResponse);
        $this->events[] = 'before-deserialization:'
            . $ctx->response->payload;

        return new TestResponse($ctx->response->payload . ':intercepted');
    }

    public function readAfterAttempt(
        OutputContext $ctx,
        ?\Throwable $error
    ): void
    {
        $this->events[] = $error === null
            ? 'after-attempt:success'
            : 'after-attempt:error';
    }
}
