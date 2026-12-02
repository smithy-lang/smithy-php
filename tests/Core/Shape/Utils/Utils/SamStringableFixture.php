<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Core\Shape\Utils\Utils;

/**
 * Test object that converts to the string `sam`.
 */
final class SamStringableFixture implements \Stringable
{
    public function __toString(): string
    {
        return 'sam';
    }
}
