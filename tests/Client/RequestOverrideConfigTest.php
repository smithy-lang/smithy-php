<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Smithy\Client\RequestOverrideConfig;
use Smithy\Client\Plugin\{
    PluginCollection,
    PluginInterface
};
use Smithy\Http\Client\{
    HttpRequestOverride,
    HttpRequestOptions,
    RequestTrailers
};
use Smithy\Http\Client\Cancellation\Cancellation;
use Smithy\Tests\Client\Plugin\Utils\RecordingPluginFixture;
use Smithy\Tests\Client\Transport\Utils\TestRequestOverride;

#[CoversClass(RequestOverrideConfig::class)]
#[CoversClass(HttpRequestOverride::class)]
final class RequestOverrideConfigTest extends TestCase
{
    public function testCreatesEmptyOverrides(): void
    {
        $overrides = RequestOverrideConfig::fromArray([]);

        self::assertNull($overrides->transportOverrides);
        self::assertNull($overrides->maxAttempts);
        self::assertNull($overrides->authSchemePreference);
        self::assertTrue($overrides->plugins->isEmpty());
    }

    public function testAcceptsCallScopedPlugins(): void
    {
        $calls = new \ArrayObject();
        $plugin = new RecordingPluginFixture('plugin', $calls);
        $collection = new PluginCollection($plugin);

        $fromCollection = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::PLUGINS => $collection
        ]);
        $fromList = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::PLUGINS => [$plugin]
        ]);
        $fromMethod = RequestOverrideConfig::fromArray([])
            ->withPlugin($plugin);

        self::assertSame(
            [$plugin],
            $fromCollection->plugins->getPlugins()
        );
        self::assertSame([$plugin], $fromList->plugins->getPlugins());
        self::assertSame([$plugin], $fromMethod->plugins->getPlugins());
    }

    public function testRejectsInvalidCallScopedPlugins(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            '@plugins must contain only PluginInterface instances.'
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::PLUGINS => [
                new \stdClass()
            ]
        ]);
    }

    public function testAcceptsCompleteHttpRequestOptions(): void
    {
        $options = new HttpRequestOptions(timeout: 2.0);
        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => $options
        ]);
        $httpOverrides = $this->httpOverrides($overrides);

        $resolved = $httpOverrides->resolveHttpOptions(
            new HttpRequestOptions(proxy: 'http://proxy.example')
        );

        self::assertNotNull($resolved);
        self::assertSame(2.0, $resolved->timeout);
        self::assertNull($resolved->proxy);
    }

    public function testResolvesPartialHttpOptions(): void
    {
        $trailers = RequestTrailers::fromArray(['x-checksum' => 'value']);
        $cancellation = new Cancellation();
        $defaults = new HttpRequestOptions(
            timeout: 9.0,
            proxy: 'http://proxy.example',
            decodeContent: true,
            trailers: $trailers,
            cancellation: $cancellation,
            responseBufferSize: 32768,
            maxBufferedResponseBytes: 2048,
            readTimeout: 8.0,
            maxResponseBodyBytes: 4096,
            uploadBufferSize: 65536,
            bufferedDownloadBufferSize: 32768
        );
        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [
                'timeout' => 2,
                'proxy' => null,
                'decode_content' => false,
                'response_buffer_size' => 65536,
                'read_timeout' => 3.5
            ]
        ]);

        $resolved = $this->httpOverrides($overrides)
            ->resolveHttpOptions($defaults);

        self::assertNotNull($resolved);
        self::assertSame(2.0, $resolved->timeout);
        self::assertNull($resolved->proxy);
        self::assertFalse($resolved->decodeContent);
        self::assertSame($trailers, $resolved->trailers);
        self::assertSame($cancellation, $resolved->cancellation);
        self::assertSame(65536, $resolved->responseBufferSize);
        self::assertSame(2048, $resolved->maxBufferedResponseBytes);
        self::assertSame(3.5, $resolved->readTimeout);
        self::assertSame(4096, $resolved->maxResponseBodyBytes);
        self::assertSame(65536, $resolved->uploadBufferSize);
        self::assertSame(
            32768,
            $resolved->bufferedDownloadBufferSize
        );
    }

    public function testExplicitNullClearsOnlyProxy(): void
    {
        $trailers = RequestTrailers::fromArray(['x-checksum' => 'value']);
        $cancellation = new Cancellation();
        $defaults = new HttpRequestOptions(
            timeout: 9.0,
            proxy: 'http://proxy.example',
            decodeContent: true,
            trailers: $trailers,
            cancellation: $cancellation,
            responseBufferSize: 32768
        );
        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [
                'timeout' => null,
                'proxy' => null,
                'decode_content' => null,
                'trailers' => null,
                'cancellation' => null,
                'response_buffer_size' => null
            ],
            RequestOverrideConfig::RETRIES => null,
            RequestOverrideConfig::AUTH => null
        ]);

        $resolved = $this->httpOverrides($overrides)
            ->resolveHttpOptions($defaults);

        self::assertNotNull($resolved);
        self::assertSame(9.0, $resolved->timeout);
        self::assertNull($resolved->proxy);
        self::assertTrue($resolved->decodeContent);
        self::assertSame($trailers, $resolved->trailers);
        self::assertSame($cancellation, $resolved->cancellation);
        self::assertSame(32768, $resolved->responseBufferSize);
        self::assertNull($overrides->maxAttempts);
        self::assertNull($overrides->authSchemePreference);
    }

    public function testExtractsHeadersRetriesAndAuthPreference(): void
    {
        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [
                'headers' => [
                    'x-one' => 'one',
                    'x-many' => ['two', 'three']
                ]
            ],
            RequestOverrideConfig::RETRIES => 2,
            RequestOverrideConfig::AUTH => [
                'sigv4',
                'httpBearerAuth',
                'sigv4'
            ]
        ]);

        self::assertSame(
            [
                'x-one' => 'one',
                'x-many' => ['two', 'three']
            ],
            $this->httpOverrides($overrides)->headers
        );
        self::assertSame(3, $overrides->maxAttempts);
        self::assertSame(
            ['sigv4', 'httpBearerAuth'],
            $overrides->authSchemePreference
        );
    }

    public function testRejectsUnknownOverride(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Unknown request override '@unknown'."
        );

        RequestOverrideConfig::fromArray(['@unknown' => true]);
    }

    public function testRejectsHttpAndTransportOverridesTogether(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            '@http and @transport cannot both be provided.'
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [],
            RequestOverrideConfig::TRANSPORT =>
                HttpRequestOverride::fromValue([])
        ]);
    }

    public function testIgnoresNullTransportOverrides(): void
    {
        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => null,
            RequestOverrideConfig::TRANSPORT => null
        ]);

        self::assertNull($overrides->transportOverrides);
    }

    public function testRejectsInvalidTransportOverride(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            '@transport must implement '
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::TRANSPORT => new \stdClass()
        ]);
    }

    public function testRejectsAllowRedirectsOverride(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Unknown @http option 'allow_redirects'."
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [
                'allow_redirects' => true
            ]
        ]);
    }

    public function testRejectsFollowRedirectsOverride(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "Unknown @http option 'follow_redirects'."
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [
                'follow_redirects' => true
            ]
        ]);
    }

    public function testRejectsInvalidHttpValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('@http.timeout must be numeric.');

        $overrides = RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => ['timeout' => '2']
        ]);
        $this->httpOverrides($overrides)
            ->resolveHttpOptions(new HttpRequestOptions());
    }

    public function testRejectsInvalidHeaders(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "@http.headers['x-test'] values must be strings."
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [
                'headers' => ['x-test' => [1]]
            ]
        ]);
    }

    public function testRejectsAssociativeHeaderValues(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            "@http.headers['x-test'] must be a list of strings."
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::HTTP => [
                'headers' => ['x-test' => ['first' => 'value']]
            ]
        ]);
    }

    public function testRejectsInvalidRetries(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            '@retries must be a non-negative integer.'
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::RETRIES => -1
        ]);
    }

    public function testRejectsInvalidAuthPreference(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            '@auth must be a non-empty list of auth scheme names.'
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::AUTH => []
        ]);
    }

    public function testRejectsAssociativeAuthPreference(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            '@auth must be a non-empty list of auth scheme names.'
        );

        RequestOverrideConfig::fromArray([
            RequestOverrideConfig::AUTH => ['preferred' => 'sigv4']
        ]);
    }

    public function testConstructorDefaultsMatchEmptyArray(): void
    {
        $overrides = new RequestOverrideConfig();

        self::assertEquals(
            RequestOverrideConfig::fromArray([]),
            $overrides
        );
    }

    public function testConstructorAcceptsTypedHttpOverride(): void
    {
        $http = new HttpRequestOverride(
            headers: ['x-one' => 'one'],
            timeout: 3.0
        );

        $overrides = new RequestOverrideConfig(http: $http);

        self::assertSame($http, $overrides->transportOverrides);
        self::assertEquals(
            RequestOverrideConfig::fromArray([
                RequestOverrideConfig::HTTP => [
                    'headers' => ['x-one' => 'one'],
                    'timeout' => 3.0
                ]
            ]),
            $overrides
        );
    }

    public function testTypedHttpOverrideKeepsClientDefaults(): void
    {
        $overrides = new RequestOverrideConfig(
            http: new HttpRequestOverride(timeout: 10.0)
        );
        $defaults = new HttpRequestOptions(
            proxy: 'http://proxy.example',
            readTimeout: 8.0
        );

        $resolved = $this->httpOverrides($overrides)
            ->resolveHttpOptions($defaults);

        self::assertNotNull($resolved);
        self::assertSame(10.0, $resolved->timeout);
        self::assertSame('http://proxy.example', $resolved->proxy);
        self::assertSame(8.0, $resolved->readTimeout);
    }

    public function testConstructorAcceptsTransportOverride(): void
    {
        $transport = new TestRequestOverride('value');

        $overrides = new RequestOverrideConfig(transport: $transport);

        self::assertSame($transport, $overrides->transportOverrides);
    }

    public function testConstructorRejectsHttpAndTransportTogether(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RequestOverrideConfig(
            http: new HttpRequestOverride(),
            transport: new TestRequestOverride('value')
        );
    }

    public function testConstructorAcceptsMaxAttempts(): void
    {
        $overrides = new RequestOverrideConfig(maxAttempts: 3);

        self::assertSame(3, $overrides->maxAttempts);
        self::assertEquals(
            RequestOverrideConfig::fromArray([
                RequestOverrideConfig::RETRIES => 2
            ]),
            $overrides
        );
    }

    public function testConstructorRejectsMaxAttemptsBelowOne(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RequestOverrideConfig(maxAttempts: 0);
    }

    public function testConstructorAcceptsAuthSchemePreference(): void
    {
        $overrides = new RequestOverrideConfig(
            authSchemePreference: ['sigv4a', 'sigv4', 'sigv4a']
        );

        self::assertSame(
            ['sigv4a', 'sigv4'],
            $overrides->authSchemePreference
        );
    }

    public function testConstructorRejectsInvalidAuthSchemePreference(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RequestOverrideConfig(authSchemePreference: []);
    }

    public function testConstructorAcceptsPlugins(): void
    {
        $plugin = new RecordingPluginFixture('plugin', new \ArrayObject());
        $collection = new PluginCollection($plugin);

        $overrides = new RequestOverrideConfig(plugins: $collection);

        self::assertSame($collection, $overrides->plugins);
    }

    private function httpOverrides(
        RequestOverrideConfig $overrides
    ): HttpRequestOverride
    {
        self::assertInstanceOf(
            HttpRequestOverride::class,
            $overrides->transportOverrides
        );

        return $overrides->transportOverrides;
    }
}
