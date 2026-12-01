<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Retry\Utils;

use Smithy\Core\Retry\{RetryInfoInterface, RetrySafety};

/**
 * Plain error that carries explicit retry information.
 */
final class RetryInfoErrorFixture extends \RuntimeException implements
    RetryInfoInterface
{
    public function __construct(
        private readonly RetrySafety $safety,
        private readonly bool $throttle,
        private readonly ?float $retryAfter
    ) {
        parent::__construct('info');
    }

    public function getRetrySafety(): RetrySafety
    {
        return $this->safety;
    }

    public function isThrottle(): bool
    {
        return $this->throttle;
    }

    public function getRetryAfter(): ?float
    {
        return $this->retryAfter;
    }
}
