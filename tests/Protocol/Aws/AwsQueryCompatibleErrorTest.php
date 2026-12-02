<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Smithy\Core\Exception\ErrorFault;
use Smithy\Http\Message\Response;
use Smithy\Protocol\Aws\AwsQueryCompatibleError;
use Smithy\Tests\Client\Protocol\Utils\ProtocolServiceFixture;

#[CoversClass(AwsQueryCompatibleError::class)]
final class AwsQueryCompatibleErrorTest extends TestCase
{
    #[DataProvider('headers')]
    public function testParsesHeader(
        string $header,
        ?string $code,
        ?ErrorFault $fault
    ): void
    {
        $error = AwsQueryCompatibleError::fromResponse(
            new Response(400, ['x-amzn-query-error' => $header])
        );

        self::assertSame($code, $error?->code);
        self::assertSame($fault, $error?->fault);
    }

    /**
     * @return iterable<string, array{string, ?string, ?ErrorFault}>
     */
    public static function headers(): iterable
    {
        yield 'sender' => [
            'Customized;Sender',
            'Customized',
            ErrorFault::Client
        ];
        yield 'receiver' => [
            'Customized;Receiver',
            'Customized',
            ErrorFault::Server
        ];
        yield 'unknown fault' => ['Customized;Other', 'Customized', null];
        yield 'code only' => ['Customized', 'Customized', null];
        yield 'padded' => [
            ' Customized ; Sender ',
            'Customized',
            ErrorFault::Client
        ];
        yield 'empty code' => [';Sender', null, null];
        yield 'missing header' => ['', null, null];
    }

    public function testAppliesToServicesWithTheTrait(): void
    {
        self::assertTrue(AwsQueryCompatibleError::appliesTo(
            new ProtocolServiceFixture([
                'aws.protocols#awsQueryCompatible' => []
            ])
        ));
        self::assertFalse(AwsQueryCompatibleError::appliesTo(
            new ProtocolServiceFixture([])
        ));
    }
}
