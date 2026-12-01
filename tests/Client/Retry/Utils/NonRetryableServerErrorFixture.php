<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Retry\Utils;

use Smithy\Core\Exception\ApiException;
use Smithy\Core\Retry\{RetryInfoInterface, RetrySafety};

/**
 * Server-fault API error whose retry information says not to retry.
 */
final class NonRetryableServerErrorFixture extends ApiException implements
    RetryInfoInterface
{
    public function getRetrySafety(): RetrySafety
    {
        return RetrySafety::No;
    }

    public function isThrottle(): bool
    {
        return false;
    }

    public function getRetryAfter(): ?float
    {
        return null;
    }
}
