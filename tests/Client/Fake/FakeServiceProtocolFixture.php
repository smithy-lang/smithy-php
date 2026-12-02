<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Fake;

use Smithy\Tests\Client\Protocol\Utils\ServiceProtocolFixture;

/**
 * Service protocol registered under the fake protocol ID.
 */
class FakeServiceProtocolFixture extends ServiceProtocolFixture
{
    public const ID = FakeProtocol::ID;
}
