<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Core\Serde;

use PHPUnit\Framework\TestCase;
use Smithy\Core\Serde\{
    Schema,
    SchemaReference
};
use Smithy\Core\Shape\ShapeType;
use Smithy\Tests\Core\Serde\Utils\SchemaTestTargetFixture;

/**
 * `Schema` is the load-bearing runtime type: every codec, every generated shape, and every hot-path
 * dispatch reads from it. The BC contract on the class docblock, properties
 * `$id`/`$type`/`$memberName`/`$memberIndex`/ `$targetClass`, plus `getMember*`, `hasTrait`,
 * `getTrait`, `isRequired`, `resolveTarget`, `withMembers`, is what the tests below
 * pin. Extension slot behavior is separately covered by {@see SchemaExtensionTest} and is
 * intentionally out of scope here.
 */
final class SchemaTest extends TestCase
{
    public function testTraitIndexesRemainStable(): void
    {
        $this->assertSame(21, Schema::T_HTTP_CHECKSUM_REQUIRED);
        $this->assertSame(22, Schema::T_REQUEST_COMPRESSION);
        $this->assertSame(23, Schema::T_ERROR);
        $this->assertSame(24, Schema::T_READ_ONLY);
        $this->assertSame(25, Schema::T_IDEMPOTENT);
        $this->assertSame(26, Schema::T_RETRYABLE);
        $this->assertSame(27, Schema::T_EC2_QUERY_NAME);
        $this->assertSame(28, Schema::T_HTTP_CHECKSUM);
        $this->assertSame(29, Schema::T_PAGINATED);
        $this->assertSame(30, Schema::T_WAITABLE);
    }

    public function testRejectsMemberWithoutIndex(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Member schema smithy.test#S$a needs a memberName and memberIndex.'
        );

        new Schema(
            id: 'smithy.test#S',
            type: ShapeType::Structure,
            members: [
                new Schema(
                    id: 'smithy.test#S$a',
                    type: ShapeType::String_,
                    memberName: 'a'
                )
            ]
        );
    }

    public function testRejectsMemberWithoutName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Member schema smithy.test#S$a needs a memberName and memberIndex.'
        );

        new Schema(
            id: 'smithy.test#S',
            type: ShapeType::Structure,
            members: [
                new Schema(
                    id: 'smithy.test#S$a',
                    type: ShapeType::String_,
                    memberIndex: 0
                )
            ]
        );
    }

    public function testStoresIdAndUnwrapsShapeTypeToInt(): void
    {
        // `$type` is declared as `int`, not ShapeType, so codec switches
        // can dispatch on a literal-int discriminant. The unwrap happens
        // once, in the constructor.
        $schema = new Schema(id: 'com.example#Foo', type: ShapeType::Structure);

        $this->assertSame('com.example#Foo', $schema->id);
        $this->assertSame(ShapeType::Structure->value, $schema->type);
    }

    public function testRootSchemaIsNotAMember(): void
    {
        $schema = new Schema(
            id: 'com.example#Root',
            type: ShapeType::Structure
        );

        $this->assertNull($schema->memberName);
        $this->assertNull($schema->memberIndex);
        $this->assertFalse($schema->isMember());
    }

    public function testMemberSchemaCarriesMemberNameAndIndex(): void
    {
        $member = new Schema(
            id: 'com.example#Root$field',
            type: ShapeType::String_,
            memberName: 'field',
            memberIndex: 3
        );

        $this->assertTrue($member->isMember());
        $this->assertSame('field', $member->memberName);
        $this->assertSame(3, $member->memberIndex);
    }

    public function testMembersAreIndexedByMemberNameNotByListOrder(): void
    {
        // The constructor accepts `$members` in any order and keys by the
        // member's own `memberIndex`, not the foreach position. Pass
        // members deliberately out of positional order to ensure the
        // implementation is really consulting `memberIndex`.
        $first = new Schema(
            id: 'com.example#S$alpha',
            type: ShapeType::String_,
            memberName: 'alpha',
            memberIndex: 0
        );
        $second = new Schema(
            id: 'com.example#S$beta',
            type: ShapeType::Integer,
            memberName: 'beta',
            memberIndex: 1
        );

        $schema = new Schema(
            id: 'com.example#S',
            type: ShapeType::Structure,
            members: [$second, $first], // deliberately reversed
        );

        $this->assertSame($first, $schema->getMember('alpha'));
        $this->assertSame($second, $schema->getMember('beta'));
        $this->assertSame($first, $schema->getMemberByIndex(0));
        $this->assertSame($second, $schema->getMemberByIndex(1));
    }

    public function testGetMemberReturnsNullForUnknownName(): void
    {
        $schema = new Schema(
            id: 'com.example#Empty',
            type: ShapeType::Structure
        );

        $this->assertNull($schema->getMember('missing'));
        $this->assertNull($schema->getMemberByIndex(99));
    }

    public function testGetMembersReturnsNameKeyedMap(): void
    {
        $member = new Schema(
            id: 'com.example#S$only',
            type: ShapeType::String_,
            memberName: 'only',
            memberIndex: 0
        );
        $schema = new Schema(
            id: 'com.example#S',
            type: ShapeType::Structure,
            members: [$member]
        );

        $this->assertSame(['only' => $member], $schema->getMembers());
        $this->assertSame([0 => $member], $schema->getMembersByIndex());
    }

    public function testMemberCountLazilyReflectsMemberMap(): void
    {
        $schema = new Schema(
            id: 'com.example#Pair',
            type: ShapeType::Structure,
            members: [
                new Schema(
                    id: 'a',
                    type: ShapeType::String_,
                    memberName: 'a',
                    memberIndex: 0
                ),
                new Schema(
                    id: 'b',
                    type: ShapeType::String_,
                    memberName: 'b',
                    memberIndex: 1
                )
            ]
        );

        // Memoized on first call.
        $first = $schema->getMemberCount();
        // Second call must hit the cache and return the same value.
        $second = $schema->getMemberCount();

        $this->assertSame(2, $first);
        $this->assertSame($first, $second);
    }

    public function testEmptyStructureHasZeroMembers(): void
    {
        $schema = new Schema(
            id: 'com.example#Unit',
            type: ShapeType::Structure
        );

        $this->assertSame(0, $schema->getMemberCount());
        $this->assertSame([], $schema->getMembers());
    }

    public function testExposesCollectionMemberForListShapes(): void
    {
        $item = new Schema(
            id: 'com.example#StringList$member',
            type: ShapeType::String_
        );
        $list = new Schema(
            id: 'com.example#StringList',
            type: ShapeType::List_,
            listMember: $item
        );

        $this->assertSame($item, $list->getListMember());
        $this->assertNull($list->getMapKey());
        $this->assertNull($list->getMapValue());
    }

    public function testExposesMapKeyAndValueSchemas(): void
    {
        $key = new Schema(id: 'com.example#Map$key', type: ShapeType::String_);
        $value = new Schema(
            id: 'com.example#Map$value',
            type: ShapeType::Integer
        );
        $map = new Schema(
            id: 'com.example#Map',
            type: ShapeType::Map,
            mapKey: $key,
            mapValue: $value
        );

        $this->assertSame($key, $map->getMapKey());
        $this->assertSame($value, $map->getMapValue());
        $this->assertNull($map->getListMember());
    }

    public function testHasTraitAndGetTraitReadFromIntKeyedPackedArray(): void
    {
        // Traits are keyed by the `T_*` int constants. A codec asks
        // "does this member carry this trait" via `hasTrait($intKey)`
        // and reads the value with `getTrait($intKey)`. Both are
        // O(1) lookups against the packed array.
        $member = new Schema(
            id: 'com.example#S$name',
            type: ShapeType::String_,
            memberName: 'name',
            memberIndex: 0,
            traits: [
                Schema::T_REQUIRED => true,
                Schema::T_JSON_NAME => 'name_out',
                Schema::T_XML_ATTRIBUTE => true
            ]
        );

        $this->assertTrue($member->hasTrait(Schema::T_REQUIRED));
        $this->assertTrue($member->hasTrait(Schema::T_JSON_NAME));
        $this->assertTrue($member->hasTrait(Schema::T_XML_ATTRIBUTE));
        $this->assertFalse($member->hasTrait(Schema::T_HTTP_HEADER));

        $this->assertSame('name_out', $member->getTrait(Schema::T_JSON_NAME));
        $this->assertNull($member->getTrait(Schema::T_HTTP_HEADER));
    }

    public function testGetTraitsReturnsWholePackedTable(): void
    {
        $traits = [
            Schema::T_REQUIRED => true,
            Schema::T_SENSITIVE => true
        ];
        $schema = new Schema(
            id: 'com.example#S',
            type: ShapeType::String_,
            traits: $traits
        );

        $this->assertSame($traits, $schema->getTraits());
    }

    public function testReadsKnownTraitsByShapeId(): void
    {
        $schema = new Schema(
            id: 'example#Shape',
            type: ShapeType::String_,
            traits: [Schema::T_SENSITIVE => true]
        );

        $this->assertTrue($schema->hasTraitById('smithy.api#sensitive'));
        $this->assertTrue($schema->getTraitById('smithy.api#sensitive'));
        $this->assertSame(
            ['smithy.api#sensitive' => true],
            $schema->getTraitsById()
        );
    }

    public function testHasTraitByIdDetectsPresentNullUnknownTrait(): void
    {
        // An unknown trait stores its raw value, which can be null.
        // hasTraitById must report it present rather than absent.
        $schema = new Schema(
            id: 'example#Shape',
            type: ShapeType::String_,
            traitsById: ['example#unknownTrait' => null]
        );

        $this->assertTrue($schema->hasTraitById('example#unknownTrait'));
        $this->assertNull($schema->getTraitById('example#unknownTrait'));
    }

    public function testReadsSyntheticErrorsByShapeId(): void
    {
        $errors = ['NotFound' => 'example#NotFound'];
        $schema = new Schema(
            id: 'example#Operation',
            type: ShapeType::Operation,
            traits: [Schema::T_ERRORS => $errors]
        );

        $this->assertSame(
            $errors,
            $schema->getTraitById('smithy.api#errors')
        );
        $this->assertSame(
            ['smithy.api#errors' => $errors],
            $schema->getTraitsById()
        );
    }

    public function testDistinguishesDirectAndEffectiveMemberTraits(): void
    {
        $member = new Schema(
            id: 'example#Shape$value',
            type: ShapeType::String_,
            memberName: 'value',
            memberIndex: 0,
            traits: [
                Schema::T_SENSITIVE => true,
                Schema::T_JSON_NAME => 'Value'
            ],
            directTraits: [Schema::T_JSON_NAME => 'Value'],
            traitsById: [
                'smithy.api#sensitive' => true,
                'smithy.api#jsonName' => 'Value'
            ],
            directTraitsById: [
                'smithy.api#jsonName' => 'Value'
            ]
        );

        $this->assertTrue($member->hasTrait(Schema::T_SENSITIVE));
        $this->assertNull($member->getDirectTrait(Schema::T_SENSITIVE));
        $this->assertSame(
            'Value',
            $member->getDirectTrait(Schema::T_JSON_NAME)
        );
        $this->assertNull(
            $member->getDirectTraitById('smithy.api#sensitive')
        );
        $this->assertSame(
            'Value',
            $member->getDirectTraitById('smithy.api#jsonName')
        );
    }

    public function testIsRequiredReadsFromRequiredTraitSlot(): void
    {
        $required = new Schema(
            id: 'com.example#S$r',
            type: ShapeType::String_,
            memberName: 'r',
            memberIndex: 0,
            traits: [Schema::T_REQUIRED => true]
        );
        $optional = new Schema(
            id: 'com.example#S$o',
            type: ShapeType::String_,
            memberName: 'o',
            memberIndex: 1
        );

        $this->assertTrue($required->isRequired());
        $this->assertFalse($optional->isRequired());
    }

    public function testResolveTargetReturnsSelfForFullyPopulatedSchema(): void
    {
        // No `targetClass` means this is not a recursive stub, the
        // schema is its own resolution.
        $schema = new Schema(id: 'com.example#Leaf', type: ShapeType::String_);

        $this->assertSame($schema, $schema->resolveTarget());
    }

    public function testResolveTargetDispatchesToTargetClassSchema(): void
    {
        // A stub schema references its target by FQCN. `resolveTarget()`
        // calls `($targetClass)::schema()` to get the fully-populated
        // graph. This is what breaks the cycle in recursive shape
        // references, the stub sits in the constructor, the real
        // graph is fetched on demand.
        $stub = new Schema(
            id: 'test#TargetRef',
            type: ShapeType::Structure,
            targetClass: SchemaTestTargetFixture::class
        );

        $resolved = $stub->resolveTarget();

        $this->assertSame(SchemaTestTargetFixture::schema(), $resolved);
        $this->assertSame('test#Target', $resolved->id);
        $this->assertNotNull($resolved->getMember('leaf'));
    }

    public function testResolveTargetCachesRuntimeReference(): void
    {
        $target = new Schema(
            id: 'smithy.test#Target',
            type: ShapeType::Structure
        );
        $calls = 0;
        $stub = new Schema(
            id: 'smithy.test#Target',
            type: ShapeType::Structure,
            target: new SchemaReference(
                static function () use ($target, &$calls): Schema
                {
                    $calls++;

                    return $target;
                }
            )
        );

        $this->assertTrue($stub->hasTarget());
        $first = $stub->resolveTarget();
        $second = $stub->resolveTarget();

        $this->assertSame($target, $first);
        $this->assertSame($first, $second);
        $this->assertSame(1, $calls);
    }

    public function testResolveTargetReturnsDirectRuntimeTarget(): void
    {
        $target = new Schema(
            id: 'smithy.test#Target',
            type: ShapeType::Structure
        );
        $stub = new Schema(
            id: $target->id,
            type: ShapeType::Structure,
            target: $target
        );

        $this->assertTrue($stub->hasTarget());
        $this->assertSame($target, $stub->resolveTarget());
    }

    public function testWithMembersReturnsFilteredCopy(): void
    {
        // Protocol layer uses this to build a body-only schema, 
        // strips HTTP-bound members while keeping every other property
        // intact. The result is a fresh Schema, not a mutation.
        $a = new Schema(
            id: 'com.example#S$a',
            type: ShapeType::String_,
            memberName: 'a',
            memberIndex: 0
        );
        $b = new Schema(
            id: 'com.example#S$b',
            type: ShapeType::String_,
            memberName: 'b',
            memberIndex: 1
        );
        $c = new Schema(
            id: 'com.example#S$c',
            type: ShapeType::String_,
            memberName: 'c',
            memberIndex: 2
        );

        $full = new Schema(
            id: 'com.example#S',
            type: ShapeType::Structure,
            memberName: 'payload',
            memberIndex: 0,
            members: [$a, $b, $c],
            traits: [Schema::T_REQUIRED => true],
            directTraits: [Schema::T_SENSITIVE => true],
            traitsById: ['example#trait' => 'effective'],
            directTraitsById: ['example#direct' => 'direct'],
            target: new Schema(
                id: 'com.example#Target',
                type: ShapeType::Structure
            ),
            enumValues: ['ONE' => 'one']
        );

        $filtered = $full->withMembers([0, 2]);

        $this->assertNotSame($full, $filtered);
        $this->assertSame($full->id, $filtered->id);
        $this->assertSame($full->type, $filtered->type);
        // Only the requested indices survived.
        $this->assertSame(['a' => $a, 'c' => $c], $filtered->getMembers());
        $this->assertSame($a, $filtered->getMemberByIndex(0));
        $this->assertNull($filtered->getMemberByIndex(1));
        $this->assertSame($c, $filtered->getMemberByIndex(2));
        // Traits are copied through, filtering the body must not
        // silently drop @required/@sensitive/etc.
        $this->assertSame([Schema::T_REQUIRED => true], $filtered->getTraits());
        $this->assertTrue($filtered->getDirectTrait(Schema::T_SENSITIVE));
        $this->assertSame(
            'effective',
            $filtered->getTraitById('example#trait')
        );
        $this->assertSame(
            'direct',
            $filtered->getDirectTraitById('example#direct')
        );
        $this->assertSame($full->target, $filtered->target);
        $this->assertSame(['ONE' => 'one'], $filtered->enumValues);
    }

    public function testWithMembersSilentlySkipsUnknownIndices(): void
    {
        // Requesting an index that isn't in the source schema is a
        // no-op for that index, the filter is a "keep these" operation,
        // not a "these must exist" invariant.
        $only = new Schema(
            id: 'com.example#S$only',
            type: ShapeType::String_,
            memberName: 'only',
            memberIndex: 0
        );
        $full = new Schema(
            id: 'com.example#S',
            type: ShapeType::Structure,
            members: [$only]
        );

        $filtered = $full->withMembers([0, 5, 99]);

        $this->assertSame(['only' => $only], $filtered->getMembers());
    }
}
