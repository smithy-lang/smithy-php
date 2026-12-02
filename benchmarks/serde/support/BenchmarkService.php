<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Serde\Support;

use Smithy\Core\Serde\Schema;
use Smithy\Core\Shape\{
    OperationInterface,
    ServiceInterface,
    ShapeType
};

/**
 * Service metadata of a benchmark model, used to build its protocol.
 */
final readonly class BenchmarkService implements ServiceInterface
{
    public function __construct(
        private string $id,
        private string $version
    ) {}

    public function getName(): string
    {
        $separator = \strrpos($this->id, '#');

        return $separator === false
            ? $this->id
            : \substr($this->id, $separator + 1);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getVersion(): string
    {
        return $this->version;
    }

    public function getSchema(): Schema
    {
        return new Schema(id: $this->id, type: ShapeType::Service);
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
