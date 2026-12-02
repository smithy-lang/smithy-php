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
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Core\Shape\OperationInterface;
use Smithy\Http\Message\HttpTransportRequest;
use Smithy\Protocol\Aws\{
    AbstractAwsJsonProtocol,
    AwsJson1_0Protocol
};
use Smithy\Tests\Client\Protocol\Utils\ProtocolServiceFixture;

#[CoversClass(AbstractAwsJsonProtocol::class)]
#[CoversClass(AwsJson1_0Protocol::class)]
final class AwsJson1_0ProtocolTest extends TestCase
{
    public function testOmitsQueryModeHeaderByDefault(): void
    {
        self::assertFalse(
            $this->serialize(new AwsJson1_0Protocol())
                ->hasHeader('x-amzn-query-mode')
        );
    }

    public function testSendsQueryModeHeaderWhenQueryCompatible(): void
    {
        $request = $this->serialize(new AwsJson1_0Protocol(
            awsQueryCompatible: true
        ));

        self::assertSame('true', $request->getHeaderLine('x-amzn-query-mode'));
        self::assertSame(
            'application/x-amz-json-1.0',
            $request->getHeaderLine('Content-Type')
        );
    }

    public function testForServiceEnablesQueryCompatibleMode(): void
    {
        $protocol = new AwsJson1_0Protocol('Prefix');
        $adapted = $protocol->forService(new ProtocolServiceFixture([
            'aws.protocols#awsQueryCompatible' => []
        ]));

        self::assertNotSame($protocol, $adapted);
        self::assertInstanceOf(AwsJson1_0Protocol::class, $adapted);
        $request = $this->serialize($adapted);
        self::assertSame('true', $request->getHeaderLine('x-amzn-query-mode'));
        self::assertSame('Prefix.Op', $request->getHeaderLine('X-Amz-Target'));
    }

    public function testForServiceKeepsProtocolForOtherServices(): void
    {
        $protocol = new AwsJson1_0Protocol();

        self::assertSame(
            $protocol,
            $protocol->forService(new ProtocolServiceFixture([]))
        );
    }

    public function testForServiceKeepsQueryCompatibleProtocol(): void
    {
        $protocol = new AwsJson1_0Protocol(awsQueryCompatible: true);

        self::assertSame(
            $protocol,
            $protocol->forService(new ProtocolServiceFixture([
                'aws.protocols#awsQueryCompatible' => []
            ]))
        );
    }

    private function serialize(AwsJson1_0Protocol $protocol): RequestInterface
    {
        $operation = $this->createStub(OperationInterface::class);
        $operation->method('getRequestTarget')->willReturn('Prefix.Op');
        $operation->method('getRuntimeIdentity')->willReturn('op');

        return HttpTransportRequest::expect($protocol->serializeRequest(
            $operation,
            $this->createStub(SerializableStructInterface::class)
        ))->request;
    }
}
