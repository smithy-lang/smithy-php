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
    public function testOmitsQueryModeHeaderForOtherServices(): void
    {
        $request = $this->serialize(new AwsJson1_0Protocol(
            new ProtocolServiceFixture([])
        ));

        self::assertFalse($request->hasHeader('x-amzn-query-mode'));
        self::assertSame(
            'application/x-amz-json-1.0',
            $request->getHeaderLine('Content-Type')
        );
    }

    public function testSendsQueryModeHeaderForQueryCompatibleServices(): void
    {
        $request = $this->serialize(new AwsJson1_0Protocol(
            new ProtocolServiceFixture([
                'aws.protocols#awsQueryCompatible' => []
            ])
        ));

        self::assertSame('true', $request->getHeaderLine('x-amzn-query-mode'));
    }

    public function testTargetPrefixDefaultsToTheServiceShapeName(): void
    {
        $request = $this->serialize(new AwsJson1_0Protocol(
            new ProtocolServiceFixture([])
        ));

        self::assertSame('Service.Op', $request->getHeaderLine('X-Amz-Target'));
    }

    public function testUsesConfiguredTargetPrefix(): void
    {
        $request = $this->serialize(new AwsJson1_0Protocol(
            new ProtocolServiceFixture([]),
            'Prefix'
        ));

        self::assertSame('Prefix.Op', $request->getHeaderLine('X-Amz-Target'));
    }

    public function testRejectsEmptyTargetPrefix(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AwsJson1_0Protocol(new ProtocolServiceFixture([]), '');
    }

    private function serialize(AwsJson1_0Protocol $protocol): RequestInterface
    {
        $operation = $this->createStub(OperationInterface::class);
        $operation->method('getName')->willReturn('Op');
        $operation->method('getRuntimeIdentity')->willReturn('op');

        return HttpTransportRequest::expect($protocol->serializeRequest(
            $operation,
            $this->createStub(SerializableStructInterface::class)
        ))->request;
    }
}
