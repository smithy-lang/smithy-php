<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Core\Shape\OperationInterface;
use Smithy\Http\Message\HttpTransportRequest;
use Smithy\Protocol\Aws\AwsJson1_1Protocol;
use Smithy\Tests\Client\Protocol\Utils\ProtocolServiceFixture;

#[CoversClass(AwsJson1_1Protocol::class)]
final class AwsJson1_1ProtocolTest extends TestCase
{
    public function testForServiceEnablesQueryCompatibleMode(): void
    {
        $adapted = (new AwsJson1_1Protocol())->forService(
            new ProtocolServiceFixture([
                'aws.protocols#awsQueryCompatible' => []
            ])
        );
        $operation = $this->createStub(OperationInterface::class);
        $operation->method('getRequestTarget')->willReturn('Prefix.Op');
        $operation->method('getRuntimeIdentity')->willReturn('op');

        $request = HttpTransportRequest::expect($adapted->serializeRequest(
            $operation,
            $this->createStub(SerializableStructInterface::class)
        ))->request;

        self::assertInstanceOf(AwsJson1_1Protocol::class, $adapted);
        self::assertSame('true', $request->getHeaderLine('x-amzn-query-mode'));
        self::assertSame(
            'application/x-amz-json-1.1',
            $request->getHeaderLine('Content-Type')
        );
    }
}
