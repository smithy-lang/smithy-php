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
 * SigV4-named scheme that puts the operation name in its signer properties.
 */
final class OperationNameSchemeFixture implements AuthSchemeInterface
{
    public function getSchemeId(): string
    {
        return 'aws.auth#sigv4';
    }

    public function getIdentityProperties(array $context): array
    {
        return [];
    }

    public function getIdentityResolver(
        IdentityResolversInterface $resolvers
    ): IdentityResolverInterface
    {
        return AnonymousIdentityResolver::instance();
    }

    public function getSignerProperties(
        array $context,
        ?OperationInterface $operation = null
    ): array
    {
        return ['operation' => $operation?->getName()];
    }

    public function getSigner(): SignerInterface
    {
        return NullSigner::instance();
    }
}
