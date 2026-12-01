<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Core\Exception\Utils;

use Smithy\Core\Exception\ApiException;
use Smithy\Core\Exception\ErrorFault;
use Smithy\Core\Retry\RetrySafety;

/**
 * Test error that sets the retry-safety and throttle overrides on a client
 * fault.
 */
final class ThrottledApiExceptionFixture extends ApiException
{
    public function __construct()
    {
        parent::__construct('throttled', ErrorFault::Client);
        $this->retrySafetyOverride = RetrySafety::Yes;
        $this->throttleOverride = true;
    }
}
