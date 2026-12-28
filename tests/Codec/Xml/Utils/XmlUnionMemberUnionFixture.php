<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codec\Xml\Utils;

use Smithy\Core\Serde\{
    Schema,
    ShapeSerializerInterface
};
use Smithy\Core\Shape\ShapeType;
use Smithy\Core\Shape\UnionInterface;

/**
 * Provide a union fixture whose variant factory accepts only a union.
 */
final class XmlUnionMemberUnionFixture implements UnionInterface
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
                    id: 'smithy.test#UnionMemberUnion$inner',
                    type: ShapeType::Union,
                    memberName: 'inner',
                    memberIndex: 0,
                    target: XmlSampleUnionFixture::schema()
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
        return $this->activeTag === 'inner' ? 0 : -1;
    }

    /** @inheritDoc */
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
     * Create a variant by member index from a union.
     */
    public static function createByIndex(
        int $index,
        XmlSampleUnionFixture $value
    ): self
    {
        return new self('inner', $value);
    }

    /**
     * Create an unknown variant.
     */
    public static function unknown(string $tag, mixed $value): self
    {
        return new self($tag, $value);
    }
}
