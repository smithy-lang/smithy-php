<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws;

use PHPUnit\Framework\Attributes\{
    CoversClass,
    DataProvider
};
use PHPUnit\Framework\TestCase;
use Smithy\Codec\Cbor\CborCodec;
use Smithy\Core\Exception\ApiException;
use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\{
    OperationInterface,
    ShapeType
};
use Smithy\Http\Message\Response;
use Smithy\Protocol\Aws\{
    AwsDocumentException,
    AwsProtocolException,
    AwsQueryCompatibleRpcV2ErrorDeserializer
};
use Smithy\Tests\Protocol\Utils\SdkBaseAwsError;

#[CoversClass(AwsQueryCompatibleRpcV2ErrorDeserializer::class)]
final class AwsQueryCompatibleRpcV2ErrorDeserializerTest extends TestCase
{
    /** CBOR map: __type "example#Failure", message "Hi". */
    private const BODY = 'uQACZl9fdHlwZW9leGFtcGxlI0ZhaWx1cmVnbWVzc2FnZWJIaQ==';

    /** CBOR map: __type "example#Failure", Message "Hi". */
    private const UPPER_MESSAGE_BODY
        = 'omZfX3R5cGVvZXhhbXBsZSNGYWlsdXJlZ01lc3NhZ2ViSGk=';

    /** CBOR map: __type "example#Failure", message "Hi", Message "Other". */
    private const BOTH_MESSAGES_BODY
        = 'o2ZfX3R5cGVvZXhhbXBsZSNGYWlsdXJlZ21lc3NhZ2ViSGlnTWVzc2FnZWVPdGhlcg==';

    /** CBOR map: __type "example#Failure", message "", Message "Other". */
    private const EMPTY_MESSAGE_BODY
        = 'o2ZfX3R5cGVvZXhhbXBsZSNGYWlsdXJlZ21lc3NhZ2VgZ01lc3NhZ2VlT3RoZXI=';

    /** CBOR map: __type "example#Failure", Message 7. */
    private const NUMBER_MESSAGE_BODY
        = 'omZfX3R5cGVvZXhhbXBsZSNGYWlsdXJlZ01lc3NhZ2UH';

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

    #[DataProvider('requestIdHeaders')]
    public function testReadsRequestIdFromHeader(
        bool $modeled,
        string $header
    ): void
    {
        $error = $this->deserializeAwsError(
            $modeled,
            [$header => 'header-request-id']
        );

        self::assertSame('header-request-id', $error->getAwsRequestId());
    }

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function requestIdHeaders(): iterable
    {
        yield 'modeled, amzn' => [true, 'x-amzn-requestid'];
        yield 'modeled, amz' => [true, 'x-amz-request-id'];
        yield 'unmodeled, amzn' => [false, 'x-amzn-requestid'];
        yield 'unmodeled, amz' => [false, 'x-amz-request-id'];
    }

    #[DataProvider('modeledCases')]
    public function testPrefersAmznRequestIdHeader(bool $modeled): void
    {
        $error = $this->deserializeAwsError(
            $modeled,
            [
                'x-amzn-requestid' => 'amzn-request-id',
                'x-amz-request-id' => 'amz-request-id'
            ]
        );

        self::assertSame('amzn-request-id', $error->getAwsRequestId());
    }

    #[DataProvider('modeledCases')]
    public function testRequestIdAndRetryAfterAreNullWithoutHeaders(
        bool $modeled
    ): void
    {
        $error = $this->deserializeAwsError($modeled, []);

        self::assertNull($error->getAwsRequestId());
        self::assertNull($error->getRetryAfter());
    }

    #[DataProvider('modeledCases')]
    public function testReadsRetryAfterFromHeader(bool $modeled): void
    {
        $error = $this->deserializeAwsError(
            $modeled,
            ['x-amz-retry-after' => '1500']
        );

        self::assertSame(1.5, $error->getRetryAfter());
    }

    #[DataProvider('modeledCases')]
    public function testIgnoresRetryAfterHeaderThatIsNotNumeric(
        bool $modeled
    ): void
    {
        $error = $this->deserializeAwsError(
            $modeled,
            ['x-amz-retry-after' => 'soon']
        );

        self::assertNull($error->getRetryAfter());
    }

    public function testQueryErrorHeaderStillWinsWithResponseMetadata(): void
    {
        $error = $this->deserialize(
            true,
            [
                'x-amzn-query-error' => 'Customized;Receiver',
                'x-amzn-requestid' => 'header-request-id',
                'x-amz-retry-after' => '1500'
            ],
            modeled: false
        );

        self::assertInstanceOf(SdkBaseAwsError::class, $error);
        self::assertSame('Customized', $error->getAwsErrorCode());
        self::assertTrue($error->isServerFault());
        self::assertSame('header-request-id', $error->getAwsRequestId());
        self::assertSame(1.5, $error->getRetryAfter());
    }

    #[DataProvider('queryCompatibleCases')]
    public function testUsesAwsErrorForDefaultServiceExceptionClass(
        bool $queryCompatible,
        string $code,
        bool $serverFault
    ): void
    {
        $error = $this->deserialize(
            $queryCompatible,
            [
                'x-amzn-query-error' => 'Customized;Receiver',
                'x-amzn-requestid' => 'header-request-id'
            ],
            modeled: false,
            serviceExceptionClass: ApiException::class
        );

        self::assertInstanceOf(AwsProtocolException::class, $error);
        self::assertSame('Hi', $error->getMessage());
        self::assertSame($code, $error->getAwsErrorCode());
        self::assertSame($serverFault, $error->isServerFault());
        self::assertSame('header-request-id', $error->getAwsRequestId());
        self::assertSame(400, $error->getHttpStatusCode());
    }

    /**
     * @return iterable<string, array{bool, string, bool}>
     */
    public static function queryCompatibleCases(): iterable
    {
        yield 'query compatible' => [true, 'Customized', true];
        yield 'not query compatible' => [false, 'Failure', false];
    }

    #[DataProvider('modeledCases')]
    public function testReadsMessageWithUppercaseKey(bool $modeled): void
    {
        $error = $this->deserializeAwsError(
            $modeled,
            [],
            self::UPPER_MESSAGE_BODY
        );

        self::assertSame('Hi', $error->getMessage());
    }

    #[DataProvider('modeledCases')]
    public function testPrefersLowercaseMessageKey(bool $modeled): void
    {
        $error = $this->deserializeAwsError(
            $modeled,
            [],
            self::BOTH_MESSAGES_BODY
        );

        self::assertSame('Hi', $error->getMessage());
    }

    #[DataProvider('modeledCases')]
    public function testPrefersEmptyLowercaseMessageKey(bool $modeled): void
    {
        $error = $this->deserializeAwsError(
            $modeled,
            [],
            self::EMPTY_MESSAGE_BODY
        );

        self::assertSame('HTTP 400: example#Failure', $error->getMessage());
    }

    #[DataProvider('modeledCases')]
    public function testKeepsErrorWhenUppercaseMessageIsNotText(
        bool $modeled
    ): void
    {
        $error = $this->deserializeAwsError(
            $modeled,
            [],
            self::NUMBER_MESSAGE_BODY
        );

        self::assertSame('Failure', $error->getAwsErrorCode());
        self::assertSame('HTTP 400: example#Failure', $error->getMessage());
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function modeledCases(): iterable
    {
        yield 'modeled' => [true];
        yield 'unmodeled' => [false];
    }

    /**
     * @param array<string, string> $headers
     */
    private function deserializeAwsError(
        bool $modeled,
        array $headers,
        string $body = self::BODY
    ): AwsDocumentException|SdkBaseAwsError
    {
        $error = $this->deserialize(false, $headers, $modeled, $body);
        if (!$error instanceof AwsDocumentException
            && !$error instanceof SdkBaseAwsError
        ) {
            self::fail('Unexpected error class ' . $error::class . '.');
        }

        return $error;
    }

    /**
     * @param array<string, string> $headers
     * @param class-string<ApiException> $serviceExceptionClass
     */
    private function deserialize(
        bool $queryCompatible,
        array $headers,
        bool $modeled = true,
        string $body = self::BODY,
        string $serviceExceptionClass = SdkBaseAwsError::class
    ): \Throwable
    {
        $operation = $this->createStub(OperationInterface::class);
        $operation->method('getServiceExceptionClass')
            ->willReturn($serviceExceptionClass);
        if ($modeled) {
            $operation->method('resolveErrorSchema')->willReturn(new Schema(
                id: 'example#Failure',
                type: ShapeType::Structure
            ));
        }

        $bytes = \base64_decode($body, true);
        self::assertIsString($bytes);

        return (new AwsQueryCompatibleRpcV2ErrorDeserializer(
            new CborCodec(),
            'rpc-v2-cbor',
            $queryCompatible
        ))->deserialize(
            $operation,
            new Response(
                400,
                ['Smithy-Protocol' => 'rpc-v2-cbor'] + $headers,
                $bytes
            )
        );
    }
}
