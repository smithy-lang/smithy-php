<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Core\Shape\OperationInterface;
use Smithy\Http\Message\HttpTransportRequest;
use Smithy\Protocol\Aws\RestXmlProtocol;
use Smithy\ProtocolTests\RestXml\Operation\ConstantQueryStringOperation;
use Smithy\ProtocolTests\RestXml\Operation\HttpPayloadTraitsOperation;
use Smithy\ProtocolTests\RestXml\Input\ConstantQueryStringInput;
use Smithy\ProtocolTests\RestXml\Shape\HttpPayloadTraitsInputOutput;

/**
 * Verify how the HTTP binding protocol sets Content-Length on empty bodies.
 */
final class RestXmlProtocolTest extends TestCase
{
    /**
     * @return iterable<string, array{OperationInterface, SerializableStructInterface, string, ?string}>
     */
    public static function contentLengthCases(): iterable
    {
        $post = HttpPayloadTraitsOperation::instance();

        yield 'POST with an empty blob payload' => [
            $post,
            new HttpPayloadTraitsInputOutput(blob: ''),
            'POST',
            '0'
        ];
        yield 'POST with a blob payload' => [
            $post,
            new HttpPayloadTraitsInputOutput(blob: 'abc'),
            'POST',
            '3'
        ];
        yield 'GET without a body' => [
            ConstantQueryStringOperation::instance(),
            new ConstantQueryStringInput(hello: 'hi'),
            'GET',
            null
        ];
    }

    #[DataProvider('contentLengthCases')]
    public function testSetsContentLengthOnlyWhenTheMethodCarriesABody(
        OperationInterface $operation,
        SerializableStructInterface $input,
        string $method,
        ?string $expected
    ): void
    {
        $request = HttpTransportRequest::expect(
            (new RestXmlProtocol())->serializeRequest($operation, $input)
        )->request;

        self::assertSame($method, $request->getMethod());
        self::assertSame(
            $expected === null ? [] : [$expected],
            $request->getHeader('content-length')
        );
    }
}
