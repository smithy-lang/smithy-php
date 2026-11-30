<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Integration\Utils;

use Smithy\Codegen\PhpSymbolProviderInterface;
use Smithy\Codegen\PhpType;

final readonly class PropertyNameSymbolProvider implements
    PhpSymbolProviderInterface
{
    public function __construct(
        private PhpSymbolProviderInterface $delegate
    ) {}

    public function toPhpType(string $shapeId): PhpType
    {
        return $this->delegate->toPhpType($shapeId);
    }

    public function toMemberType(
        string $parentShapeId,
        string $memberName
    ): PhpType
    {
        return $this->delegate->toMemberType($parentShapeId, $memberName);
    }

    public function toPropertyName(string $memberName): string
    {
        return match ($memberName) {
            'name' => 'integratedName',
            'Message' => 'errorMessage',
            default => $this->delegate->toPropertyName($memberName)
        };
    }

    public function toClassName(string $shapeId): string
    {
        return $this->delegate->toClassName($shapeId);
    }

    public function toShortClassName(string $shapeId): string
    {
        return $this->delegate->toShortClassName($shapeId);
    }
}
