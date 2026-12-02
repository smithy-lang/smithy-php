<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Protocol\Utils;

/**
 * Service protocol with its own protocol ID.
 */
final class SecondServiceProtocolFixture extends ServiceProtocolFixture
{
    public const ID = 'example#second';
}
