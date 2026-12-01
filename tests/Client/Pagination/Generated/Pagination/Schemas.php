<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Pagination\Generated\Pagination;

use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\ShapeType;
use Smithy\Tests\Client\Pagination\Generated\Pagination\Input\ListMapsInput;
use Smithy\Tests\Client\Pagination\Generated\Pagination\Input\ListStringsInput;
use Smithy\Tests\Client\Pagination\Generated\Pagination\Input\ListWithoutPageSizeInput;
use Smithy\Tests\Client\Pagination\Generated\Pagination\Output\ListMapsOutput;
use Smithy\Tests\Client\Pagination\Generated\Pagination\Output\ListStringsOutput;
use Smithy\Tests\Client\Pagination\Generated\Pagination\Output\ListWithoutPageSizeOutput;

/**
 * Centralized schema registry for all shapes in this service.
 *
 * Stores Schema objects as lazy public static properties.
 * Each structure has a dedicated member initializer.
 */
final class Schemas
{
    public static Schema $ListMapsInput;
    public static Schema $ListMapsOutput;
    public static Schema $ListStringsInput;
    public static Schema $ListStringsOutput;
    public static Schema $ListWithoutPageSizeInput;
    public static Schema $ListWithoutPageSizeOutput;

    public static function listMapsInput(): Schema
    {
        if (isset(self::$ListMapsInput)) {
            return self::$ListMapsInput;
        }

        return self::$ListMapsInput = new Schema(
            id: 'smithy.pagination#ListMapsInput',
            type: ShapeType::Structure,
            members: [
                new Schema(id: 'smithy.pagination#ListMapsInput$exclusiveStartKey', type: ShapeType::Map, memberName: 'exclusiveStartKey', memberIndex: 0, mapKey: SchemasMembers::$shared['smithy.pagination#PaginationTokenMap$key'] ??= new Schema(id: 'smithy.pagination#PaginationTokenMap$key', type: ShapeType::String_, memberName: 'key', memberIndex: 0), mapValue: SchemasMembers::$shared['smithy.pagination#PaginationTokenMap$value'] ??= new Schema(id: 'smithy.pagination#PaginationTokenMap$value', type: ShapeType::String_, memberName: 'value', memberIndex: 1)),
                new Schema(id: 'smithy.pagination#ListMapsInput$limit', type: ShapeType::Integer, memberName: 'limit', memberIndex: 1)
            ],
            targetClass: ListMapsInput::class
        );
    }

    public static function listMapsOutput(): Schema
    {
        if (isset(self::$ListMapsOutput)) {
            return self::$ListMapsOutput;
        }

        return self::$ListMapsOutput = new Schema(
            id: 'smithy.pagination#ListMapsOutput',
            type: ShapeType::Structure,
            members: [
                new Schema(id: 'smithy.pagination#ListMapsOutput$items', type: ShapeType::List_, memberName: 'items', memberIndex: 0, listMember: SchemasMembers::$shared['smithy.pagination#Items$member'] ??= new Schema(id: 'smithy.pagination#Items$member', type: ShapeType::String_, memberName: 'member', memberIndex: 0)),
                new Schema(id: 'smithy.pagination#ListMapsOutput$lastEvaluatedKey', type: ShapeType::Map, memberName: 'lastEvaluatedKey', memberIndex: 1, mapKey: SchemasMembers::$shared['smithy.pagination#PaginationTokenMap$key'] ??= new Schema(id: 'smithy.pagination#PaginationTokenMap$key', type: ShapeType::String_, memberName: 'key', memberIndex: 0), mapValue: SchemasMembers::$shared['smithy.pagination#PaginationTokenMap$value'] ??= new Schema(id: 'smithy.pagination#PaginationTokenMap$value', type: ShapeType::String_, memberName: 'value', memberIndex: 1))
            ],
            targetClass: ListMapsOutput::class
        );
    }

    public static function listStringsInput(): Schema
    {
        if (isset(self::$ListStringsInput)) {
            return self::$ListStringsInput;
        }

        return self::$ListStringsInput = new Schema(
            id: 'smithy.pagination#ListStringsInput',
            type: ShapeType::Structure,
            members: [
                new Schema(id: 'smithy.pagination#ListStringsInput$nextToken', type: ShapeType::String_, memberName: 'nextToken', memberIndex: 0),
                new Schema(id: 'smithy.pagination#ListStringsInput$pageSize', type: ShapeType::Integer, memberName: 'pageSize', memberIndex: 1)
            ],
            targetClass: ListStringsInput::class
        );
    }

    public static function listStringsOutput(): Schema
    {
        if (isset(self::$ListStringsOutput)) {
            return self::$ListStringsOutput;
        }

        return self::$ListStringsOutput = new Schema(
            id: 'smithy.pagination#ListStringsOutput',
            type: ShapeType::Structure,
            members: [
                new Schema(id: 'smithy.pagination#ListStringsOutput$items', type: ShapeType::List_, memberName: 'items', memberIndex: 0, listMember: SchemasMembers::$shared['smithy.pagination#Items$member'] ??= new Schema(id: 'smithy.pagination#Items$member', type: ShapeType::String_, memberName: 'member', memberIndex: 0)),
                new Schema(id: 'smithy.pagination#ListStringsOutput$nextToken', type: ShapeType::String_, memberName: 'nextToken', memberIndex: 1)
            ],
            targetClass: ListStringsOutput::class
        );
    }

    public static function listWithoutPageSizeInput(): Schema
    {
        if (isset(self::$ListWithoutPageSizeInput)) {
            return self::$ListWithoutPageSizeInput;
        }

        return self::$ListWithoutPageSizeInput = new Schema(
            id: 'smithy.pagination#ListWithoutPageSizeInput',
            type: ShapeType::Structure,
            members: [
                new Schema(id: 'smithy.pagination#ListWithoutPageSizeInput$cursor', type: ShapeType::String_, memberName: 'cursor', memberIndex: 0)
            ],
            targetClass: ListWithoutPageSizeInput::class
        );
    }

    public static function listWithoutPageSizeOutput(): Schema
    {
        if (isset(self::$ListWithoutPageSizeOutput)) {
            return self::$ListWithoutPageSizeOutput;
        }

        return self::$ListWithoutPageSizeOutput = new Schema(
            id: 'smithy.pagination#ListWithoutPageSizeOutput',
            type: ShapeType::Structure,
            members: [
                new Schema(id: 'smithy.pagination#ListWithoutPageSizeOutput$items', type: ShapeType::List_, memberName: 'items', memberIndex: 0, listMember: SchemasMembers::$shared['smithy.pagination#Items$member'] ??= new Schema(id: 'smithy.pagination#Items$member', type: ShapeType::String_, memberName: 'member', memberIndex: 0)),
                new Schema(id: 'smithy.pagination#ListWithoutPageSizeOutput$cursor', type: ShapeType::String_, memberName: 'cursor', memberIndex: 1)
            ],
            targetClass: ListWithoutPageSizeOutput::class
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
