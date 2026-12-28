<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codec\Cbor\Utils;

use Smithy\Core\Serde\{
    Schema,
    ShapeSerializerInterface
};
use Smithy\Core\Shape\ShapeType;
use Smithy\Core\Shape\UnionInterface;

/**
 * Provide a union fixture whose variant factory accepts only a union.
 */
final class CborUnionMemberUnionFixture implements UnionInterface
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
            id: 'smithy.test#UnionMemberUnion',
            type: ShapeType::Union,
            targetClass: self::class,
            members: [
                new Schema(
                    id: 'smithy.test#UnionMemberUnion$st',
                    type: ShapeType::Union,
                    memberName: 'st',
                    memberIndex: 0,
                    target: CborDeserializerSampleUnionFixture::schema()
                ),
                new Schema(
                    id: 'smithy.test#UnionMemberUnion$sample',
                    type: ShapeType::Union,
                    memberName: 'sample',
                    memberIndex: 1,
                    target: CborDeserializerSampleUnionFixture::schema()
                )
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

    /** @inheritDoc */
    public function tag(): string
    {
        return $this->activeTag;
    }

    /** @inheritDoc */
    public function getMemberIndex(): int
    {
        return match ($this->activeTag) {
            'st' => 0,
            'sample' => 1,
            default => -1
        };
    }

    /** @inheritDoc */
    public function value(): mixed
    {
        return $this->activeValue;
    }

    /**
     * Create a variant by tag.
     */
    public static function create(string $tag, mixed $value): self
    {
        return new self($tag, $value);
    }

    /**
     * Create a variant by member index from a union.
     */
    public static function createByIndex(
        int $index,
        CborDeserializerSampleUnionFixture $value
    ): self
    {
        return new self($index === 0 ? 'st' : 'sample', $value);
    }

    /**
     * Create an unknown variant.
     */
    public static function unknown(string $tag, mixed $value): self
    {
        return new self($tag, $value);
    }
}
