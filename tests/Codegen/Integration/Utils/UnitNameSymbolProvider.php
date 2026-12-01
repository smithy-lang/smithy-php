<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Integration\Utils;

use Smithy\Codegen\PhpSymbolProviderInterface;
use Smithy\Codegen\PhpType;

final readonly class UnitNameSymbolProvider implements
    PhpSymbolProviderInterface
{
    public function __construct(
        private PhpSymbolProviderInterface $delegate
    ) {}

    public function toPhpType(string $shapeId): PhpType
    {
        return $shapeId === 'smithy.api#Unit'
            ? new PhpType(
                typeHint: 'EmptyShape',
                fqcn: $this->toClassName($shapeId)
            )
            : $this->delegate->toPhpType($shapeId);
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
        return $this->delegate->toPropertyName($memberName);
    }

    public function toClassName(string $shapeId): string
    {
        if ($shapeId !== 'smithy.api#Unit') {
            return $this->delegate->toClassName($shapeId);
        }

        return (string) \preg_replace(
            '/\\\\Unit$/',
            '\\\\EmptyShape',
            $this->delegate->toClassName($shapeId)
        );
    }

    public function toShortClassName(string $shapeId): string
    {
        return $shapeId === 'smithy.api#Unit'
            ? 'EmptyShape'
            : $this->delegate->toShortClassName($shapeId);
    }
}
