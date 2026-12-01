<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Core\Serde\Utils;

use Smithy\Core\Serde\Schema;
use Smithy\Core\Serde\SchemaExtensionProviderInterface;

/**
 * Test provider that counts calls and returns a fixed value, or a value built
 * from the schema ID when none is given.
 */
final class CountingExtensionProviderFixture implements
    SchemaExtensionProviderInterface
{
    public int $calls = 0;

    public function __construct(private readonly ?string $prefix = null) {}

    public function provide(Schema $schema): mixed
    {
        $this->calls++;

        return $this->prefix === null ? null : $this->prefix . $schema->id;
    }
}
