<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Smithy\Codec\Json\JsonCodec;
use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\{
    OperationInterface,
    ShapeType
};
use Smithy\Http\Message\Response;
use Smithy\Protocol\Aws\{
    AwsDocumentException,
    AwsJsonErrorDeserializer
};
use Smithy\Tests\Protocol\Utils\SdkBaseAwsError;

#[CoversClass(AwsJsonErrorDeserializer::class)]
final class AwsJsonErrorDeserializerTest extends TestCase
{
    private const BODY = '{"__type":"example#Failure","message":"Hi"}';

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
    }

    public function testUsesTypeWhenHeaderIsMissing(): void
    {
        $error = $this->deserialize(true, []);

        self::assertInstanceOf(AwsDocumentException::class, $error);
        self::assertSame('Failure', $error->getAwsErrorCode());
        self::assertTrue($error->isClientFault());
    }

    public function testUsesStatusWhenHeaderHasNoFault(): void
    {
        $error = $this->deserialize(
            true,
            ['x-amzn-query-error' => 'Customized'],
            status: 503
        );

        self::assertInstanceOf(AwsDocumentException::class, $error);
        self::assertSame('Customized', $error->getAwsErrorCode());
        self::assertTrue($error->isServerFault());
    }

    public function testIgnoresHeaderWhenNotQueryCompatible(): void
    {
        $error = $this->deserialize(
            false,
            ['x-amzn-query-error' => 'Customized;Receiver']
        );

        self::assertInstanceOf(AwsDocumentException::class, $error);
        self::assertSame('Failure', $error->getAwsErrorCode());
        self::assertTrue($error->isClientFault());
    }

    /**
     * @param array<string, string> $headers
     */
    private function deserialize(
        bool $queryCompatible,
        array $headers,
        bool $modeled = true,
        int $status = 400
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

        return (new AwsJsonErrorDeserializer(
            new JsonCodec(),
            $queryCompatible
        ))->deserialize(
            $operation,
            new Response($status, $headers, self::BODY)
        );
    }
}
