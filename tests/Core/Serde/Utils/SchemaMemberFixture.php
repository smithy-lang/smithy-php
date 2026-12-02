<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Core\Serde\Utils;

use Smithy\Core\Serde\Schema;

/**
 * Look up member schemas that a test knows exist.
 */
final class SchemaMemberFixture
{
    private function __construct() {}

    /**
     * @throws \OutOfBoundsException If the schema has no member with the name.
     */
    public static function get(Schema $schema, string $name): Schema
    {
        return $schema->getMember($name)
            ?? throw new \OutOfBoundsException("Missing member {$name}.");
    }
}
