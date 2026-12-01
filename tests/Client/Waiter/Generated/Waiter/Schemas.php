<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Waiter\Generated\Waiter;

use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\ShapeType;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Input\GetThingInput;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Output\GetThingOutput;

/**
 * Centralized schema registry for all shapes in this service.
 *
 * Stores Schema objects as lazy public static properties.
 * Each structure has a dedicated member initializer.
 */
final class Schemas
{
    public static Schema $GetThingInput;
    public static Schema $GetThingOutput;

    public static function getThingInput(): Schema
    {
        if (isset(self::$GetThingInput)) {
            return self::$GetThingInput;
        }

        return self::$GetThingInput = new Schema(
            id: 'smithy.waiter#GetThingInput',
            type: ShapeType::Structure,
            members: [
                new Schema(id: 'smithy.waiter#GetThingInput$thingId', type: ShapeType::String_, memberName: 'thingId', memberIndex: 0, traits: [14 => true])
            ],
            targetClass: GetThingInput::class
        );
    }

    public static function getThingOutput(): Schema
    {
        if (isset(self::$GetThingOutput)) {
            return self::$GetThingOutput;
        }

        return self::$GetThingOutput = new Schema(
            id: 'smithy.waiter#GetThingOutput',
            type: ShapeType::Structure,
            members: [
                new Schema(id: 'smithy.waiter#GetThingOutput$status', type: ShapeType::String_, memberName: 'status', memberIndex: 0),
                new Schema(id: 'smithy.waiter#GetThingOutput$failureReason', type: ShapeType::String_, memberName: 'failureReason', memberIndex: 1)
            ],
            targetClass: GetThingOutput::class
        );
    }

}

/**
 * Shared list and map member schemas for this service, keyed by member ID.
 *
 * Held here rather than on Schemas so no generated shape property can collide with it.
 */
final class SchemasMembers
{
    /** @var array<string, Schema> */
    public static array $shared = [];
}
