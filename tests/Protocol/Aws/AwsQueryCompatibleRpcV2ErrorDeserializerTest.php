<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Smithy\Codec\Cbor\CborCodec;
use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\{
    OperationInterface,
    ShapeType
};
use Smithy\Http\Message\Response;
use Smithy\Protocol\Aws\{
    AwsDocumentException,
    AwsQueryCompatibleRpcV2ErrorDeserializer
};
use Smithy\Tests\Protocol\Utils\SdkBaseAwsError;

#[CoversClass(AwsQueryCompatibleRpcV2ErrorDeserializer::class)]
final class AwsQueryCompatibleRpcV2ErrorDeserializerTest extends TestCase
{
    /** CBOR map: __type "example#Failure", message "Hi". */
    private const BODY = 'uQACZl9fdHlwZW9leGFtcGxlI0ZhaWx1cmVnbWVzc2FnZWJIaQ==';

    public function testReadsCodeAndFaultOfUnmodeledErrorFromHeader(): void
    {
        $error = $this->deserialize(
            true,
            ['x-amzn-query-error' => 'Customized;Receiver'],
            modeled: false
        );

        self::assertInstanceOf(SdkBaseAwsError::class, $error);
        self::assertSame('Customized', $error->getAwsErrorCode());
        self::assertTrue($error->isServerFault());
    }

    public function testReadsCodeAndFaultOfModeledErrorFromHeader(): void
    {
        $error = $this->deserialize(
            true,
            ['x-amzn-query-error' => 'Customized;Receiver']
        );

        self::assertInstanceOf(AwsDocumentException::class, $error);
        self::assertSame('example#Failure', $error->getSchema()->id);
        self::assertSame('Customized', $error->getAwsErrorCode());
        self::assertTrue($error->isServerFault());
        self::assertSame(400, $error->getHttpStatusCode());
    }

    public function testExposesShapeNameWhenHeaderIsMissing(): void
    {
        $error = $this->deserialize(true, []);

        self::assertInstanceOf(AwsDocumentException::class, $error);
        self::assertSame('Failure', $error->getAwsErrorCode());
        self::assertTrue($error->isClientFault());
    }

    public function testIgnoresHeaderWhenNotQueryCompatible(): void
    {
        $error = $this->deserialize(
            false,
            ['x-amzn-query-error' => 'Customized;Receiver'],
            modeled: false
        );

        self::assertInstanceOf(SdkBaseAwsError::class, $error);
        self::assertSame('Failure', $error->getAwsErrorCode());
        self::assertTrue($error->isClientFault());
    }

    /**
     * @param array<string, string> $headers
     */
    private function deserialize(
        bool $queryCompatible,
        array $headers,
        bool $modeled = true
    ): \Throwable
    {
        $operation = $this->createStub(OperationInterface::class);
        $operation->method('getServiceExceptionClass')
            ->willReturn(SdkBaseAwsError::class);
        if ($modeled) {
            $operation->method('resolveErrorSchema')->willReturn(new Schema(
                id: 'example#Failure',
                type: ShapeType::Structure
            ));
        }

        return (new AwsQueryCompatibleRpcV2ErrorDeserializer(
            new CborCodec(),
            'rpc-v2-cbor',
            $queryCompatible
        ))->deserialize(
            $operation,
            new Response(
                400,
                ['Smithy-Protocol' => 'rpc-v2-cbor'] + $headers,
                \base64_decode(self::BODY, true)
            )
        );
    }
}
