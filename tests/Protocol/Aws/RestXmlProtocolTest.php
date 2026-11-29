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
use Smithy\ProtocolTests\RestXml\Operation\HttpPayloadWithStructureOperation;
use Smithy\ProtocolTests\RestXml\Input\ConstantQueryStringInput;
use Smithy\ProtocolTests\RestXml\Shape\HttpPayloadTraitsInputOutput;
use Smithy\ProtocolTests\RestXml\Shape\HttpPayloadWithStructureInputOutput;

/**
 * Verify when the HTTP binding protocol sets Content-Length: for any request
 * that has a payload, including an empty one, and for no other request.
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
        yield 'POST without a payload member value' => [
            $post,
            new HttpPayloadTraitsInputOutput(foo: 'x'),
            'POST',
            null
        ];
        yield 'PUT with a structure payload' => [
            HttpPayloadWithStructureOperation::instance(),
            new HttpPayloadWithStructureInputOutput(),
            'PUT',
            'body'
        ];
        yield 'GET without a body' => [
            ConstantQueryStringOperation::instance(),
            new ConstantQueryStringInput(hello: 'hi'),
            'GET',
            null
        ];
    }

    #[DataProvider('contentLengthCases')]
    public function testSetsContentLengthOnlyForARequestWithAPayload(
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
        if ($expected === 'body') {
            $expected = (string) \strlen((string) $request->getBody());
        }
        self::assertSame(
            $expected === null ? [] : [$expected],
            $request->getHeader('content-length')
        );
    }
}
