<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws\AwsJson1_0QueryCompatible;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Smithy\Auth\NoAuthScheme;
use Smithy\Client\Auth\StaticAuthSchemeResolver;
use Smithy\Client\Dynamic\{
    DynamicClient,
    DynamicOperation
};
use Smithy\Client\Retry\NoRetryStrategy;
use Smithy\Core\Model\SmithyModel;
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Core\Shape\Utils\ArrayShapeSerializer;
use Smithy\Http\Message\Response;
use Smithy\Protocol\Aws\{
    AwsDocumentException,
    AwsJson1_0ClientProtocol
};
use Smithy\Tests\Protocol\ProtocolTestLoader;
use Smithy\Tests\Utils\Http\MockHttpClient;

/**
 * Run the Smithy query-compatible AWS JSON 1.0 client tests.
 */
final class DynamicClientProtocolTest extends TestCase
{
    private const MODEL_PATH = __DIR__
        . '/../../../../tools/codegen-output/models'
        . '/aws-json-1-0-query-compatible.json';
    private const OPERATION = 'aws.protocoltests.json10#'
        . 'QueryCompatibleOperation';

    /**
     * @param array<string, mixed> $test
     */
    #[DataProvider('requestCases')]
    public function testRequestSerialization(array $test): void
    {
        $http = new MockHttpClient();
        $client = $this->createClient($http);
        $sentinel = new \RuntimeException('Request captured.');
        $http->fallbackException($sentinel);

        try {
            $client->executeOperation(
                $this->operation($client),
                $this->createInput($client)
            );
            self::fail('The request reached no HTTP transport.');
        } catch (\RuntimeException $error) {
            self::assertSame($sentinel, $error);
        }

        $request = $http->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $request);
        self::assertSame($test['method'], $request->getMethod());
        self::assertSame($test['uri'], $request->getUri()->getPath());
        foreach ($test['headers'] as $name => $value) {
            self::assertSame(
                $value,
                $request->getHeaderLine((string) $name),
                "Header '{$name}' value mismatch"
            );
        }
        self::assertSame($test['body'], (string) $request->getBody());
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function requestCases(): iterable
    {
        foreach (self::loader()->getRequestTests(self::OPERATION) as $test) {
            yield $test['id'] => [$test];
        }
    }

    /**
     * @param array<string, mixed> $test
     */
    #[DataProvider('errorCases')]
    public function testErrorResponseDeserialization(array $test): void
    {
        $http = new MockHttpClient();
        $client = $this->createClient($http);
        $http->queueResponse(new Response(
            $test['code'],
            $test['headers'],
            $test['body']
        ));

        try {
            $client->executeOperation(
                $this->operation($client),
                $this->createInput($client)
            );
            self::fail("Expected modeled error {$test['errorShapeId']}.");
        } catch (AwsDocumentException $error) {
            self::assertSame(
                $test['errorShapeId'],
                $error->getSchema()->id
            );
            self::assertSame(
                $test['params'],
                ArrayShapeSerializer::toArray($error)
            );
            self::assertSame(
                $test['vendorParams']['code'],
                $error->getAwsErrorCode()
            );
            self::assertSame(
                ($test['vendorParams']['type'] ?? 'Sender') === 'Sender',
                $error->isClientFault()
            );
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function errorCases(): iterable
    {
        $tests = self::loader()->getErrorResponseTests(self::OPERATION);
        foreach ($tests as $test) {
            yield $test['id'] => [$test];
        }
    }

    private function createClient(MockHttpClient $http): DynamicClient
    {
        return DynamicClient::create(
            model: SmithyModel::fromFile(self::MODEL_PATH),
            protocols: [AwsJson1_0ClientProtocol::ID => AwsJson1_0ClientProtocol::class],
            protocolPreference: [AwsJson1_0ClientProtocol::ID],
            httpClient: $http,
            endpoint: 'https://example.amazonaws.com',
            supportedAuthSchemes: [NoAuthScheme::instance()],
            retryStrategy: NoRetryStrategy::instance(),
            authSchemeResolver: StaticAuthSchemeResolver::noAuth()
        );
    }

    private function operation(DynamicClient $client): DynamicOperation
    {
        $operation = $client->getOperation('QueryCompatibleOperation');
        self::assertInstanceOf(DynamicOperation::class, $operation);

        return $operation;
    }

    private function createInput(
        DynamicClient $client
    ): SerializableStructInterface
    {
        return $this->operation($client)->createInputFromValue([]);
    }

    private static function loader(): ProtocolTestLoader
    {
        static $loader;

        return $loader ??= new ProtocolTestLoader(self::MODEL_PATH);
    }
}
