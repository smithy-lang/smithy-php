<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codec\Json\Fixture;

use Smithy\Core\Serde\{
    Schema,
    ShapeSerializerInterface
};
use Smithy\Core\Shape\ShapeType;
use Smithy\Core\Shape\UnionInterface;

/**
 * Provide a union fixture whose variant factory accepts only a structure.
 */
final class JsonStructMemberUnionFixture implements UnionInterface
{
    private static ?Schema $SCHEMA = null;

    private function __construct(
        private readonly string $activeTag,
        private readonly mixed $activeValue
    )
    {
    }

    /**
     * Return the fixture schema.
     */
    public static function schema(): Schema
    {
        if (self::$SCHEMA !== null) {
            return self::$SCHEMA;
        }

        self::$SCHEMA = new Schema(
            id: 'smithy.test#JsonStructMemberUnion',
            type: ShapeType::Union,
            targetClass: self::class,
            members: [
                new Schema(
                    id: 'smithy.test#JsonStructMemberUnion$sample',
                    type: ShapeType::Structure,
                    memberName: 'sample',
                    memberIndex: 0,
                    target: SampleStruct::schema()
                ),
            ]
        );

        return self::$SCHEMA;
    }

    /** @inheritDoc */
    public function getSchema(): Schema
    {
        return self::schema();
    }

    /** @inheritDoc */
    public function serialize(ShapeSerializerInterface $serializer, int $idx): void
    {
        $serializer->serializeUnion(self::schema(), $this, $idx);
    }

    /**
     * Return the active tag.
     */
    public function tag(): string
    {
        return $this->activeTag;
    }

    /** @inheritDoc */
    public function getMemberIndex(): int
    {
        return $this->activeTag === 'sample' ? 0 : -1;
    }

    /**
     * Return the active value.
     */
    public function value(): mixed
    {
        return $this->activeValue;
    }

    /**
     * Create a known variant.
     */
    public static function create(string $tag, mixed $value): self
    {
        return new self($tag, $value);
    }

    /**
     * Create a variant by member index from a structure.
     */
    public static function createByIndex(int $index, SampleStruct $value): self
    {
        return new self('sample', $value);
    }

    /**
     * Create an unknown variant.
     */
    public static function unknown(string $tag, mixed $value): self
    {
        return new self($tag, $value);
    }
}
