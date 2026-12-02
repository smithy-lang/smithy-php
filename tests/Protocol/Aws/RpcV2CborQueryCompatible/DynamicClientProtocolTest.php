<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws\RpcV2CborQueryCompatible;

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
    AwsQueryCompatibleRpcV2CborProtocol
};
use Smithy\Tests\Protocol\ProtocolTestLoader;
use Smithy\Tests\Utils\Http\MockHttpClient;

/**
 * Run the Smithy query-compatible RPC v2 CBOR client tests.
 */
final class DynamicClientProtocolTest extends TestCase
{
    private const MODEL_PATH = __DIR__
        . '/../../../../tools/codegen-output/models'
        . '/rpcv2-cbor-query-compatible.json';
    private const NAMESPACE = 'aws.protocoltests.rpcv2cbor#';
    private const OPERATIONS = [
        'QueryCompatibleRpcV2Protocol' => 'QueryCompatibleOperation',
        'NonQueryCompatibleRpcV2Protocol' => 'NonQueryCompatibleOperation'
    ];

    /**
     * @param array<string, mixed> $test
     */
    #[DataProvider('requestCases')]
    public function testRequestSerialization(
        string $service,
        string $operationName,
        array $test
    ): void
    {
        $http = new MockHttpClient();
        $client = $this->createClient($http, $service);
        $sentinel = new \RuntimeException('Request captured.');
        $http->fallbackException($sentinel);

        try {
            $client->executeOperation(
                $this->operation($client, $operationName),
                $this->createInput($client, $operationName)
            );
            self::fail('The request reached no HTTP transport.');
        } catch (\RuntimeException $error) {
            self::assertSame($sentinel, $error);
        }

        $request = $http->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $request);
        self::assertSame($test['method'], $request->getMethod());
        self::assertSame($test['uri'], $request->getUri()->getPath());
        foreach ($test['headers'] ?? [] as $name => $value) {
            self::assertSame(
                $value,
                $request->getHeaderLine((string) $name),
                "Header '{$name}' value mismatch"
            );
        }
        foreach ($test['forbidHeaders'] ?? [] as $name) {
            self::assertFalse($request->hasHeader((string) $name));
        }
        self::assertSame('', (string) $request->getBody());
    }

    /**
     * @return iterable<string, array{string, string, array<string, mixed>}>
     */
    public static function requestCases(): iterable
    {
        foreach (self::OPERATIONS as $service => $operationName) {
            $tests = self::loader()->getRequestTests(
                self::NAMESPACE . $operationName
            );
            foreach ($tests as $test) {
                yield $test['id'] => [$service, $operationName, $test];
            }
        }
    }

    /**
     * @param array<string, mixed> $test
     */
    #[DataProvider('errorCases')]
    public function testErrorResponseDeserialization(array $test): void
    {
        $http = new MockHttpClient();
        $client = $this->createClient($http, 'QueryCompatibleRpcV2Protocol');
        $http->queueResponse(new Response(
            $test['code'],
            $test['headers'],
            (string) \base64_decode($test['body'], true)
        ));

        try {
            $client->executeOperation(
                $this->operation($client, 'QueryCompatibleOperation'),
                $this->createInput($client, 'QueryCompatibleOperation')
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
        $tests = self::loader()->getErrorResponseTests(
            self::NAMESPACE . 'QueryCompatibleOperation'
        );
        foreach ($tests as $test) {
            yield $test['id'] => [$test];
        }
    }

    private function createClient(
        MockHttpClient $http,
        string $service
    ): DynamicClient
    {
        return DynamicClient::create(
            model: SmithyModel::fromFile(self::MODEL_PATH),
            serviceId: self::NAMESPACE . $service,
            protocols: [
                AwsQueryCompatibleRpcV2CborProtocol::ID =>
                    AwsQueryCompatibleRpcV2CborProtocol::class
            ],
            protocolPreference: [AwsQueryCompatibleRpcV2CborProtocol::ID],
            httpClient: $http,
            endpoint: 'https://example.amazonaws.com',
            supportedAuthSchemes: [NoAuthScheme::instance()],
            retryStrategy: NoRetryStrategy::instance(),
            authSchemeResolver: StaticAuthSchemeResolver::noAuth()
        );
    }

    private function operation(
        DynamicClient $client,
        string $operationName
    ): DynamicOperation
    {
        $operation = $client->getOperation($operationName);
        self::assertInstanceOf(DynamicOperation::class, $operation);

        return $operation;
    }

    private function createInput(
        DynamicClient $client,
        string $operationName
    ): SerializableStructInterface
    {
        return $this->operation($client, $operationName)
            ->createInputFromValue([]);
    }

    private static function loader(): ProtocolTestLoader
    {
        static $loader;

        return $loader ??= new ProtocolTestLoader(self::MODEL_PATH);
    }
}
