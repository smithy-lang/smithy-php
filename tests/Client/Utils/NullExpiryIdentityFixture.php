<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Utils;

use Smithy\Auth\IdentityInterface;

/**
 * Identity that never expires.
 */
final class NullExpiryIdentityFixture implements IdentityInterface
{
    public function getExpirationTime(): ?float
    {
        return null;
    }
}
