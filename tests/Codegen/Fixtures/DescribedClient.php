<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Fixtures;

use Smithy\Client\AbstractClient;

/**
 * Custom client base class with a method of its own, used to check that
 * generated operation methods stay clear of inherited methods.
 */
abstract class DescribedClient extends AbstractClient
{
    public function describeRuntime(): string
    {
        $this->hiddenHelper();

        return static::class;
    }

    private function hiddenHelper(): void {}
}
