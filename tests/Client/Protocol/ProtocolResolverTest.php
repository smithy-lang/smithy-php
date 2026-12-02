<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Protocol;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Smithy\Client\Protocol\ProtocolResolver;
use Smithy\Protocol\RpcV2\{
    RpcV2CborClientProtocol,
    RpcV2JsonClientProtocol
};
use Smithy\Tests\Client\Dynamic\Utils\IdentifiedProtocolFixture;
use Smithy\Tests\Client\Protocol\Utils\{
    FirstServiceProtocolFixture,
    ProtocolServiceFixture,
    SecondServiceProtocolFixture,
    ServiceProtocolFixture
};

#[CoversClass(ProtocolResolver::class)]
final class ProtocolResolverTest extends TestCase
{
    public function testDefaultsResolveRpcV2Cbor(): void
    {
        $protocol = ProtocolResolver::defaults()->resolveProtocol(
            new ProtocolServiceFixture([
                RpcV2CborClientProtocol::ID => true
            ])
        );

        self::assertInstanceOf(RpcV2CborClientProtocol::class, $protocol);
    }

    public function testDefaultsResolveRpcV2Json(): void
    {
        $protocol = ProtocolResolver::defaults()->resolveProtocol(
            new ProtocolServiceFixture([
                RpcV2JsonClientProtocol::ID => true
            ])
        );

        self::assertInstanceOf(RpcV2JsonClientProtocol::class, $protocol);
    }

    public function testDefaultsRegisterProtocolClasses(): void
    {
        self::assertSame(
            [
                RpcV2CborClientProtocol::ID => RpcV2CborClientProtocol::class,
                RpcV2JsonClientProtocol::ID => RpcV2JsonClientProtocol::class
            ],
            ProtocolResolver::defaults()->getProtocols()
        );
    }

    public function testBuildsNewProtocolInstanceForEveryResolve(): void
    {
        $service = new ProtocolServiceFixture([
            RpcV2CborClientProtocol::ID => true
        ]);
        $resolver = ProtocolResolver::defaults();

        self::assertNotSame(
            $resolver->resolveProtocol($service),
            $resolver->resolveProtocol($service)
        );
    }

    public function testDefaultsRetainDeterministicRegistrationOrder(): void
    {
        $resolver = ProtocolResolver::defaults();
        $service = new ProtocolServiceFixture([
            RpcV2CborClientProtocol::ID => true,
            RpcV2JsonClientProtocol::ID => true
        ]);

        self::assertSame(
            [
                RpcV2CborClientProtocol::ID,
                RpcV2JsonClientProtocol::ID
            ],
            \array_keys($resolver->getApplicableProtocols($service))
        );
        self::assertInstanceOf(
            RpcV2CborClientProtocol::class,
            $resolver->resolveProtocol($service)
        );
    }

    public function testResolvesInPreferenceOrder(): void
    {
        $resolver = new ProtocolResolver(
            protocols: [
                FirstServiceProtocolFixture::ID =>
                    FirstServiceProtocolFixture::class,
                SecondServiceProtocolFixture::ID =>
                    SecondServiceProtocolFixture::class
            ],
            preference: [SecondServiceProtocolFixture::ID]
        );
        $service = new ProtocolServiceFixture([
            FirstServiceProtocolFixture::ID => true,
            SecondServiceProtocolFixture::ID => true
        ]);

        $protocol = $resolver->resolveProtocol($service);

        self::assertInstanceOf(SecondServiceProtocolFixture::class, $protocol);
        self::assertSame($service, $protocol->service);
    }

    public function testBuildsRegisteredProtocolFromTheService(): void
    {
        $service = new ProtocolServiceFixture([
            ServiceProtocolFixture::ID => true
        ]);
        $resolver = new ProtocolResolver([
            ServiceProtocolFixture::ID => ServiceProtocolFixture::class
        ]);

        $protocol = $resolver->resolveProtocol(
            $service,
            protocolId: ServiceProtocolFixture::ID
        );

        self::assertInstanceOf(ServiceProtocolFixture::class, $protocol);
        self::assertSame($service, $protocol->service);
    }

    public function testExplicitProtocolOverridesPreference(): void
    {
        $first = new IdentifiedProtocolFixture('example#first');
        $service = new ProtocolServiceFixture([
            FirstServiceProtocolFixture::ID => true,
            SecondServiceProtocolFixture::ID => true
        ]);

        self::assertSame(
            $first,
            (new ProtocolResolver([
                SecondServiceProtocolFixture::ID =>
                    SecondServiceProtocolFixture::class
            ]))->resolveProtocol($service, protocol: $first)
        );
    }

    public function testRejectsMismatchedExplicitProtocolId(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Protocol implementation example#actual does not match '
            . 'configured protocol example#requested.'
        );

        (new ProtocolResolver())->resolveProtocol(
            new ProtocolServiceFixture(['example#actual' => true]),
            protocolId: 'example#requested',
            protocol: new IdentifiedProtocolFixture('example#actual')
        );
    }

    public function testRejectsExplicitUnmodeledProtocol(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'Protocol example#unmodeled is not modeled by service '
            . 'example#Service.'
        );

        (new ProtocolResolver())->resolveProtocol(
            new ProtocolServiceFixture([]),
            protocol: new IdentifiedProtocolFixture('example#unmodeled')
        );
    }

    public function testRejectsMissingImplementation(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'No runtime implementation is available for protocol '
            . 'example#missing.'
        );

        (new ProtocolResolver())->resolveProtocol(
            new ProtocolServiceFixture(['example#missing' => true]),
            protocolId: 'example#missing'
        );
    }

    public function testRejectsRegisteredClassWithDifferentProtocolId(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Protocol implementation example#first does not match '
            . 'registered protocol example#other.'
        );

        (new ProtocolResolver([
            'example#other' => FirstServiceProtocolFixture::class
        ]))->resolveProtocol(
            new ProtocolServiceFixture(['example#other' => true]),
            protocolId: 'example#other'
        );
    }

    /**
     * @param array<mixed> $protocols
     */
    #[DataProvider('invalidRegistrations')]
    public function testRejectsRegistrationThatIsNotAProtocolClass(
        array $protocols
    ): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Protocol mappings must contain protocol shape IDs mapped to '
            . 'ClientProtocolInterface class names.'
        );

        new ProtocolResolver($protocols);
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function invalidRegistrations(): iterable
    {
        yield 'other class' => [['example#protocol' => \stdClass::class]];
        yield 'unknown class' => [['example#protocol' => 'Missing\\Protocol']];
        yield 'empty ID' => [['' => FirstServiceProtocolFixture::class]];
    }

    public function testListsApplicableProtocolsInSelectionOrder(): void
    {
        $resolver = new ProtocolResolver(
            protocols: [
                FirstServiceProtocolFixture::ID =>
                    FirstServiceProtocolFixture::class,
                SecondServiceProtocolFixture::ID =>
                    SecondServiceProtocolFixture::class
            ],
            preference: [SecondServiceProtocolFixture::ID]
        );

        self::assertSame(
            [
                SecondServiceProtocolFixture::ID =>
                    SecondServiceProtocolFixture::class,
                FirstServiceProtocolFixture::ID =>
                    FirstServiceProtocolFixture::class
            ],
            $resolver->getApplicableProtocols(
                new ProtocolServiceFixture([
                    FirstServiceProtocolFixture::ID => true,
                    SecondServiceProtocolFixture::ID => true
                ])
            )
        );
    }

    public function testMergeUsesNewRegistrationsAndPreferenceFirst(): void
    {
        $resolver = (new ProtocolResolver([
            FirstServiceProtocolFixture::ID =>
                ServiceProtocolFixture::class
        ]))->merge(new ProtocolResolver(
            protocols: [
                FirstServiceProtocolFixture::ID =>
                    FirstServiceProtocolFixture::class,
                SecondServiceProtocolFixture::ID =>
                    SecondServiceProtocolFixture::class
            ],
            preference: [SecondServiceProtocolFixture::ID]
        ));

        self::assertInstanceOf(
            SecondServiceProtocolFixture::class,
            $resolver->resolveProtocol(
                new ProtocolServiceFixture([
                    FirstServiceProtocolFixture::ID => true,
                    SecondServiceProtocolFixture::ID => true
                ])
            )
        );
        self::assertSame(
            FirstServiceProtocolFixture::class,
            $resolver->getProtocols()[FirstServiceProtocolFixture::ID]
        );
    }
}
