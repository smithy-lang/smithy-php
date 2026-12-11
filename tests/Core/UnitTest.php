<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Core;

use PHPUnit\Framework\TestCase;
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Core\Serde\ShapeSerializerInterface;
use Smithy\Core\Shape\ShapeType;
use Smithy\Core\Shape\Utils\ArrayShapeSerializer;
use Smithy\Core\Unit;

final class UnitTest extends TestCase
{
    public function testSchemaIsTheEmptyPreludeStructure(): void
    {
        $schema = Unit::schema();

        $this->assertSame('smithy.api#Unit', $schema->id);
        $this->assertSame(ShapeType::Structure->value, $schema->type);
        $this->assertSame([], $schema->getMembers());
        $this->assertSame($schema, Unit::schema());
        $this->assertSame($schema, (new Unit())->getSchema());
    }

    public function testIsASerializableStructure(): void
    {
        $unit = Unit::fromMembers([]);

        $this->assertInstanceOf(Unit::class, $unit);
        $this->assertInstanceOf(SerializableStructInterface::class, $unit);
        $this->assertNull($unit->getMemberValue(Unit::schema()));
    }

    public function testSerializesAsAnEmptyStructure(): void
    {
        $unit = new Unit();
        $serializer = $this->createMock(ShapeSerializerInterface::class);
        $serializer->expects($this->once())
            ->method('serializeStruct')
            ->with(Unit::schema(), $unit, 3);

        $unit->serialize($serializer, 3);
    }

    public function testSerializesNoMembers(): void
    {
        $serializer = $this->createMock(ShapeSerializerInterface::class);
        $serializer->expects($this->never())->method($this->anything());

        (new Unit())->serializeMembers($serializer);
    }

    public function testReadsAsAnEmptyArray(): void
    {
        $unit = new Unit();

        $this->assertInstanceOf(\ArrayAccess::class, $unit);
        $this->assertFalse(isset($unit['Anything']));
        $this->assertNull($unit['Anything']);
    }

    public function testRejectsArrayWrites(): void
    {
        $this->expectException(\BadMethodCallException::class);

        $unit = new Unit();
        $unit['Anything'] = 'value';
    }

    public function testConvertsToAndFromAnEmptyArray(): void
    {
        $this->assertSame([], (new Unit())->toArray());
        $this->assertInstanceOf(Unit::class, Unit::fromArray([]));
        $this->assertSame([], ArrayShapeSerializer::toArray(new Unit()));
    }
}
