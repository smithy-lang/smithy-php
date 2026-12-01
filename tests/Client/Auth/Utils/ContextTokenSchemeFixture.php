<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Auth\Utils;

use Smithy\Auth\{
    AnonymousIdentityResolver,
    AuthSchemeInterface,
    IdentityResolverInterface,
    IdentityResolversInterface,
    NullSigner,
    SignerInterface
};
use Smithy\Core\Shape\OperationInterface;

/**
 * SigV4-named scheme that copies the client context `token` into its
 * identity and signer properties.
 */
final class ContextTokenSchemeFixture implements AuthSchemeInterface
{
    public function getSchemeId(): string
    {
        return 'aws.auth#sigv4';
    }

    /** @param array<string, mixed> $context */
    public function getIdentityProperties(array $context): array
    {
        return ['identityContext' => $context['token'] ?? null];
    }

    public function getIdentityResolver(
        IdentityResolversInterface $resolvers
    ): IdentityResolverInterface
    {
        return AnonymousIdentityResolver::instance();
    }

    /** @param array<string, mixed> $context */
    public function getSignerProperties(
        array $context,
        ?OperationInterface $operation = null
    ): array
    {
        return ['signerContext' => $context['token'] ?? null];
    }

    public function getSigner(): SignerInterface
    {
        return NullSigner::instance();
    }
}
