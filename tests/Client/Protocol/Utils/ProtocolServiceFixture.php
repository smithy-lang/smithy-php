<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Protocol\Utils;

use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\{
    OperationInterface,
    ServiceInterface,
    ShapeType
};

/**
 * Service whose schema carries the given protocol traits.
 */
final readonly class ProtocolServiceFixture implements ServiceInterface
{
    /** @param array<string, mixed> $traits */
    public function __construct(private array $traits) {}

    public function getName(): string
    {
        return 'Service';
    }

    public function getId(): string
    {
        return 'example#Service';
    }

    public function getVersion(): string
    {
        return '1';
    }

    public function getSchema(): Schema
    {
        return new Schema(
            id: $this->getId(),
            type: ShapeType::Service,
            traitsById: $this->traits
        );
    }

    public function getOperations(): array
    {
        return [];
    }

    public function getOperation(string $name): ?OperationInterface
    {
        return null;
    }
}
