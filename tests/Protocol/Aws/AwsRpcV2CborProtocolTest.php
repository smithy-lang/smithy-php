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
use Smithy\Protocol\Aws\AwsRpcV2CborProtocol;
use Smithy\Protocol\RpcV2\RpcV2CborProtocol;
use Smithy\Tests\Client\Protocol\Utils\ProtocolServiceFixture;
use Smithy\Tests\Protocol\RpcV2\Cbor\Fixtures\RpcV2CborOperationFixture;

#[CoversClass(AwsRpcV2CborProtocol::class)]
final class AwsRpcV2CborProtocolTest extends TestCase
{
    public function testSharesTheRpcV2CborProtocolId(): void
    {
        self::assertSame(
            RpcV2CborProtocol::ID,
            (new AwsRpcV2CborProtocol())->getId()
        );
    }

    public function testOmitsQueryModeHeaderByDefault(): void
    {
        $request = $this->serialize(new AwsRpcV2CborProtocol());

        self::assertSame(
            'rpc-v2-cbor',
            $request->getHeaderLine('Smithy-Protocol')
        );
        self::assertFalse($request->hasHeader('x-amzn-query-mode'));
    }

    public function testSendsQueryModeHeaderWhenQueryCompatible(): void
    {
        $request = $this->serialize(new AwsRpcV2CborProtocol(true));

        self::assertSame('true', $request->getHeaderLine('x-amzn-query-mode'));
        self::assertSame(
            'rpc-v2-cbor',
            $request->getHeaderLine('Smithy-Protocol')
        );
    }

    public function testForServiceEnablesQueryCompatibleMode(): void
    {
        $protocol = new AwsRpcV2CborProtocol();
        $adapted = $protocol->forService(new ProtocolServiceFixture([
            'aws.protocols#awsQueryCompatible' => []
        ]));

        self::assertNotSame($protocol, $adapted);
        self::assertInstanceOf(AwsRpcV2CborProtocol::class, $adapted);
        self::assertSame(
            'true',
            $this->serialize($adapted)->getHeaderLine('x-amzn-query-mode')
        );
    }

    public function testForServiceKeepsProtocolForOtherServices(): void
    {
        $protocol = new AwsRpcV2CborProtocol();

        self::assertSame(
            $protocol,
            $protocol->forService(new ProtocolServiceFixture([]))
        );
    }

    public function testForServiceKeepsQueryCompatibleProtocol(): void
    {
        $protocol = new AwsRpcV2CborProtocol(true);

        self::assertSame(
            $protocol,
            $protocol->forService(new ProtocolServiceFixture([
                'aws.protocols#awsQueryCompatible' => []
            ]))
        );
    }

    private function serialize(
        AwsRpcV2CborProtocol $protocol
    ): RequestInterface
    {
        $schema = new Schema(
            id: 'smithy.api#Unit',
            type: ShapeType::Structure
        );

        return HttpTransportRequest::expect($protocol->serializeRequest(
            new RpcV2CborOperationFixture($schema, $schema),
            StructDocument::fromMembers($schema, [])
        ))->request;
    }
}
