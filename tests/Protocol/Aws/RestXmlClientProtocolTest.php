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
use Smithy\Protocol\Aws\RestXmlClientProtocol;
use Smithy\ProtocolTests\RestXml\Operation\ConstantQueryStringOperation;
use Smithy\ProtocolTests\RestXml\RestXmlService;
use Smithy\ProtocolTests\RestXml\Operation\HttpPayloadTraitsOperation;
use Smithy\ProtocolTests\RestXml\Operation\HttpPayloadWithStructureOperation;
use Smithy\ProtocolTests\RestXml\Operation\HttpPayloadWithUnionOperation;
use Smithy\ProtocolTests\RestXml\Operation\RecursiveShapesOperation;
use Smithy\ProtocolTests\RestXml\Operation\XmlUnionsOperation;
use Smithy\ProtocolTests\RestXml\Input\ConstantQueryStringInput;
use Smithy\ProtocolTests\RestXml\Input\RecursiveShapesRequest;
use Smithy\ProtocolTests\RestXml\Input\XmlUnionsRequest;
use Smithy\ProtocolTests\RestXml\Shape\HttpPayloadTraitsInputOutput;
use Smithy\ProtocolTests\RestXml\Shape\HttpPayloadWithStructureInputOutput;
use Smithy\ProtocolTests\RestXml\Shape\HttpPayloadWithUnionInputOutput;
use Smithy\ProtocolTests\RestXml\Shape\NestedPayload;
use Smithy\ProtocolTests\RestXml\Shape\RecursiveShapesInputOutputNested1;
use Smithy\ProtocolTests\RestXml\Shape\RecursiveShapesInputOutputNested2;
use Smithy\ProtocolTests\RestXml\Shape\UnionPayload;
use Smithy\ProtocolTests\RestXml\Shape\XmlUnionShape;
use Smithy\Tests\Client\Protocol\Utils\ProtocolServiceFixture;

/**
 * Verify when the HTTP binding protocol sets Content-Length: for any request
 * that has a payload, including an empty one, and for no other request.
 */
final class RestXmlClientProtocolTest extends TestCase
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
        yield 'PUT with an empty structure payload' => [
            HttpPayloadWithStructureOperation::instance(),
            new HttpPayloadWithStructureInputOutput(new NestedPayload()),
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

    /**
     * @return iterable<string, array{OperationInterface, SerializableStructInterface}>
     */
    public static function xmlBodies(): iterable
    {
        yield 'input structure with nested structures' => [
            RecursiveShapesOperation::instance(),
            new RecursiveShapesRequest(
                new RecursiveShapesInputOutputNested1(
                    'a',
                    new RecursiveShapesInputOutputNested2('b')
                )
            )
        ];
        yield 'input structure with a nested union' => [
            XmlUnionsOperation::instance(),
            new XmlUnionsRequest(
                XmlUnionShape::unionValue(XmlUnionShape::booleanValue(true))
            )
        ];
        yield 'structure payload' => [
            HttpPayloadWithStructureOperation::instance(),
            new HttpPayloadWithStructureInputOutput(
                new NestedPayload('hello', 'Phreddy')
            )
        ];
        yield 'union payload' => [
            HttpPayloadWithUnionOperation::instance(),
            new HttpPayloadWithUnionInputOutput(UnionPayload::greeting('hello'))
        ];
    }

    #[DataProvider('xmlBodies')]
    public function testEachElementIsInTheServiceXmlNamespace(
        OperationInterface $operation,
        SerializableStructInterface $input
    ): void
    {
        $body = $this->serializeBody(
            new ProtocolServiceFixture([
                'smithy.api#xmlNamespace' => ['uri' => 'http://foo.com']
            ]),
            $operation,
            $input
        );

        $document = new \DOMDocument();
        self::assertTrue($document->loadXML($body));
        foreach ($document->getElementsByTagName('*') as $element) {
            self::assertSame(
                'http://foo.com',
                $element->namespaceURI,
                "<{$element->nodeName}> in {$body}"
            );
        }
    }

    #[DataProvider('xmlBodies')]
    public function testOmitsDefaultNamespaceWhenServiceHasNone(
        OperationInterface $operation,
        SerializableStructInterface $input
    ): void
    {
        $body = $this->serializeBody(
            new ProtocolServiceFixture([]),
            $operation,
            $input
        );

        self::assertStringNotContainsString('xmlns=', $body);
    }

    private function serializeBody(
        ProtocolServiceFixture $service,
        OperationInterface $operation,
        SerializableStructInterface $input
    ): string
    {
        $request = HttpTransportRequest::expect(
            (new RestXmlClientProtocol($service))
                ->serializeRequest($operation, $input)
        )->request;

        return (string) $request->getBody();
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
            (new RestXmlClientProtocol(RestXmlService::instance()))
                ->serializeRequest($operation, $input)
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
