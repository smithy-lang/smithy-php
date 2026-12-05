<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Fixtures;

use Smithy\Client\ClientInterface;

/**
 * Custom client base interface with a method of its own.
 */
interface DescribedClientInterface extends ClientInterface
{
    public function describeEndpoint(): string;
}
