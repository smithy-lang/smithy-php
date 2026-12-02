<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\Document\StructDocument;
use Smithy\Core\Shape\ShapeType;
use Smithy\Http\Message\HttpTransportRequest;
use Smithy\Protocol\Aws\AwsRpcV2CborClientProtocol;
use Smithy\Protocol\RpcV2\RpcV2CborClientProtocol;
use Smithy\Tests\Client\Protocol\Utils\ProtocolServiceFixture;
use Smithy\Tests\Protocol\RpcV2\Cbor\Fixtures\RpcV2CborOperationFixture;

#[CoversClass(AwsRpcV2CborClientProtocol::class)]
final class AwsRpcV2CborClientProtocolTest extends TestCase
{
    public function testExtendsRpcV2CborProtocolWithItsId(): void
    {
        $protocol = new AwsRpcV2CborClientProtocol(
            new ProtocolServiceFixture([])
        );

        self::assertInstanceOf(RpcV2CborClientProtocol::class, $protocol);
        self::assertSame(RpcV2CborClientProtocol::ID, $protocol->getId());
    }

    public function testOmitsQueryModeHeaderForOtherServices(): void
    {
        $request = $this->serialize(new ProtocolServiceFixture([]));

        self::assertSame(
            'rpc-v2-cbor',
            $request->getHeaderLine('Smithy-Protocol')
        );
        self::assertFalse($request->hasHeader('x-amzn-query-mode'));
    }

    public function testSendsQueryModeHeaderForQueryCompatibleServices(): void
    {
        $request = $this->serialize(new ProtocolServiceFixture([
            'aws.protocols#awsQueryCompatible' => []
        ]));

        self::assertSame('true', $request->getHeaderLine('x-amzn-query-mode'));
        self::assertSame(
            'rpc-v2-cbor',
            $request->getHeaderLine('Smithy-Protocol')
        );
    }

    private function serialize(ProtocolServiceFixture $service): RequestInterface
    {
        $schema = new Schema(
            id: 'smithy.api#Unit',
            type: ShapeType::Structure
        );

        return HttpTransportRequest::expect(
            (new AwsRpcV2CborClientProtocol($service))
                ->serializeRequest(
                    new RpcV2CborOperationFixture($schema, $schema),
                    StructDocument::fromMembers($schema, [])
                )
        )->request;
    }
}
