<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Dynamic;

use PHPUnit\Framework\Attributes\{CoversClass, DataProvider};
use PHPUnit\Framework\TestCase;
use Smithy\Client\Dynamic\DynamicClientRuntime;
use Smithy\Core\Serde\SchemaTraitRegistry;
use Smithy\Protocol\RpcV2\RpcV2CborClientProtocol;
use Smithy\Tests\Client\Endpoint\Bytecode\Fixture\VariadicFunctionFixture;
use Smithy\Tests\Client\Protocol\Utils\ServiceProtocolFixture;
use Smithy\Tests\Client\Fake\TestAuthSchemeFixture;

#[CoversClass(DynamicClientRuntime::class)]
final class DynamicClientRuntimeTest extends TestCase
{
    public function testMergesRegisteredRuntimeImplementations(): void
    {
        $authScheme = new TestAuthSchemeFixture('example#auth');
        $function = new VariadicFunctionFixture();
        $traits = new SchemaTraitRegistry();
        $runtime = (new DynamicClientRuntime())->merge(
            new DynamicClientRuntime(
                protocols: [
                    ServiceProtocolFixture::ID =>
                        ServiceProtocolFixture::class
                ],
                authSchemes: [$authScheme],
                endpointFunctions: [
                    $function->getName() => $function
                ],
                endpointAuthSchemeIds: [
                    'custom' => 'example#auth'
                ],
                protocolPreference: ['example#protocol'],
                traitRegistry: $traits,
                errorDiscriminatorTraits: [
                    'example#errorCode' => 'code'
                ]
            )
        );

        self::assertSame(
            ServiceProtocolFixture::class,
            $runtime->getProtocols()[ServiceProtocolFixture::ID]
        );
        self::assertSame([$authScheme], $runtime->getAuthSchemes());
        self::assertSame(
            $function,
            $runtime->getEndpointFunctions()[$function->getName()]
        );
        self::assertSame(
            ['custom' => 'example#auth'],
            $runtime->getEndpointAuthSchemeIds()
        );
        self::assertSame(
            'example#protocol',
            $runtime->getProtocolPreference()[0]
        );
        self::assertSame($traits, $runtime->getTraitRegistry());
        self::assertSame(
            ['example#errorCode' => 'code'],
            $runtime->getErrorDiscriminatorTraits()
        );
    }

    /**
     * @param array<mixed> $protocols
     */
    #[DataProvider('invalidProtocolClassProvider')]
    public function testRejectsProtocolsThatAreNotProtocolClasses(
        array $protocols
    ): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'mapped to ClientProtocolInterface class names'
        );

        new DynamicClientRuntime(protocols: $protocols);
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function invalidProtocolClassProvider(): iterable
    {
        yield 'other class' => [['example#other' => \stdClass::class]];
        yield 'unknown class' => [['example#other' => 'Missing\\Protocol']];
    }

    /**
     * @param \Closure(): DynamicClientRuntime $create
     */
    #[DataProvider('invalidRegistrationProvider')]
    public function testRejectsInvalidRegistrations(
        string $message,
        \Closure $create
    ): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $create();
    }

    /**
     * @return iterable<string, array{
     *     string,
     *     \Closure(): DynamicClientRuntime
     * }>
     */
    public static function invalidRegistrationProvider(): iterable
    {
        yield 'protocol ID' => [
            'Protocol mappings must contain protocol shape IDs',
            static fn(): DynamicClientRuntime => new DynamicClientRuntime(
                protocols: ['' => RpcV2CborClientProtocol::class]
            )
        ];
        yield 'authentication scheme ID' => [
            'Authentication scheme IDs cannot be empty.',
            static fn(): DynamicClientRuntime => new DynamicClientRuntime(
                authSchemes: [new TestAuthSchemeFixture('')]
            )
        ];
        yield 'endpoint function name' => [
            'Endpoint function mappings must contain function names',
            static fn(): DynamicClientRuntime => new DynamicClientRuntime(
                endpointFunctions: [
                    '' => new VariadicFunctionFixture()
                ]
            )
        ];
        yield 'endpoint authentication alias' => [
            'Endpoint auth scheme mappings must contain names',
            static fn(): DynamicClientRuntime => new DynamicClientRuntime(
                endpointAuthSchemeIds: ['' => 'example#auth']
            )
        ];
        yield 'protocol preference' => [
            'Protocol preference entries must be protocol shape IDs.',
            static fn(): DynamicClientRuntime => new DynamicClientRuntime(
                protocolPreference: ['']
            )
        ];
        yield 'error discriminator trait' => [
            'Error discriminator trait mappings must contain',
            static fn(): DynamicClientRuntime => new DynamicClientRuntime(
                errorDiscriminatorTraits: ['' => 'code']
            )
        ];
    }
}
