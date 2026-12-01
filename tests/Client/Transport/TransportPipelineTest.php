<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Transport;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Smithy\Client\{
    ClientConfig,
    ClientPipeline,
    RequestOverrideConfig
};
use Smithy\Client\Endpoint\StaticEndpointResolver;
use Smithy\Client\Interceptor\InterceptorChain;
use Smithy\Core\Endpoint\Endpoint;
use Smithy\Http\Client\{
    HttpClientTransport,
    HttpRequestOptions
};
use Smithy\Tests\Client\Fake\{
    FakeInput,
    FakeOperation,
    FakeOutput
};
use Smithy\Tests\Client\Transport\Utils\{
    TestHttpTransport,
    TestInterceptor,
    TestOptions,
    TestProtocol,
    TestRequestOverride,
    TestRetryStrategy,
    TestTransport
};
use Smithy\Tests\Utils\Http\MockHttpClient;

#[CoversClass(ClientPipeline::class)]
#[CoversClass(ClientConfig::class)]
#[CoversClass(RequestOverrideConfig::class)]
final class TransportPipelineTest extends TestCase
{
    public function testExecutesWithoutHttpMessages(): void
    {
        $transport = new TestTransport();
        $config = new ClientConfig(
            protocol: new TestProtocol(),
            transport: $transport,
            endpointResolver: new StaticEndpointResolver(
                new Endpoint('test://service')
            )
        );

        $output = (new ClientPipeline($config))->execute(
            FakeOperation::instance(),
            new FakeInput('hello')
        );

        self::assertInstanceOf(FakeOutput::class, $output);
        self::assertSame('output:input:hello', $output->value);
        self::assertSame($transport, $config->transport);
        $request = $transport->request;
        self::assertNotNull($request);
        self::assertSame('test://service', $request->endpoint);
        self::assertSame('input:hello', $request->payload);
    }

    public function testExecutesInterceptorRetryPathWithoutHttpMessages(): void
    {
        $transport = new TestTransport(failuresRemaining: 1);
        $interceptor = new TestInterceptor();
        $retryStrategy = new TestRetryStrategy();
        $config = new ClientConfig(
            protocol: new TestProtocol(),
            transport: $transport,
            endpointResolver: new StaticEndpointResolver(
                new Endpoint('test://service')
            ),
            interceptors: new InterceptorChain($interceptor),
            retryStrategy: $retryStrategy
        );

        $output = (new ClientPipeline($config))->execute(
            FakeOperation::instance(),
            new FakeInput('hello')
        );

        self::assertInstanceOf(FakeOutput::class, $output);
        self::assertSame(
            'output:input:hello:retry-loop:transmit:intercepted',
            $output->value
        );
        self::assertSame(2, $transport->sendCalls);
        self::assertSame(1, $transport->prepareCalls);
        self::assertSame(
            'input:hello:retry-loop:transmit',
            $transport->retryRequest?->payload
        );
        self::assertNull($transport->retryResponse);
        self::assertSame(
            'first attempt failed',
            $transport->retryError?->getMessage()
        );
        self::assertSame(1, $retryStrategy->refreshCalls);
        self::assertSame(1, $retryStrategy->successCalls);
        self::assertSame([
            'after-serialization:input:hello',
            'before-retry-loop:input:hello',
            'before-attempt:input:hello:retry-loop',
            'before-transmit:input:hello:retry-loop',
            'after-attempt:error',
            'before-attempt:input:hello:retry-loop',
            'before-transmit:input:hello:retry-loop',
            'after-transmit:output:input:hello:retry-loop:transmit',
            'before-deserialization:output:input:hello:retry-loop:transmit',
            'after-attempt:success'
        ], $interceptor->events);
    }

    public function testRejectsIncompatibleProtocolAndTransport(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Protocol and transport message exchanges are incompatible.'
        );

        new ClientConfig(
            protocol: new TestProtocol(),
            transport: new HttpClientTransport(
                new MockHttpClient()
            ),
            endpointResolver: new StaticEndpointResolver(
                new Endpoint('https://example.test')
            )
        );
    }

    public function testRejectsHeaderOverridesForNonHttpTransport(): void
    {
        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [
                'headers' => ['x-test' => 'value']
            ]
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'HTTP request overrides require an HTTP transport.'
        );

        $overrides->resolveTransportOptions(new TestTransport());
    }

    public function testAcceptsOverridesForCompatibleCustomHttpTransport(): void
    {
        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [
                'headers' => ['x-test' => 'value'],
                'timeout' => 2.0
            ]
        ]);

        $options = $overrides->resolveTransportOptions(
            new TestHttpTransport(new HttpRequestOptions(timeout: 5.0))
        );

        self::assertInstanceOf(HttpRequestOptions::class, $options);
        self::assertSame(2.0, $options->timeout);
    }

    public function testRejectsHttpOptionsWithoutOptionCapability(): void
    {
        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => ['timeout' => 2.0]
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'HTTP request option overrides require a transport that supports '
        );

        $overrides->resolveTransportOptions(new TestHttpTransport());
    }

    public function testAppliesCustomTransportOverrides(): void
    {
        $transport = new TestTransport();
        $config = new ClientConfig(
            protocol: new TestProtocol(),
            transport: $transport,
            endpointResolver: new StaticEndpointResolver(
                new Endpoint('test://service')
            )
        );
        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::TRANSPORT =>
                new TestRequestOverride('custom')
        ]);

        $output = (new ClientPipeline($config))->execute(
            FakeOperation::instance(),
            new FakeInput('hello'),
            $overrides
        );

        self::assertInstanceOf(FakeOutput::class, $output);
        self::assertSame(
            'output:input:hello:custom',
            $output->value
        );
        self::assertInstanceOf(TestOptions::class, $transport->options);
        self::assertSame('custom', $transport->options->value);
    }
}
