<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Integration\Utils;

use Smithy\Codegen\PhpSymbolProviderInterface;
use Smithy\Codegen\PhpType;

final readonly class SchemaAccessorCollisionSymbolProvider implements
    PhpSymbolProviderInterface
{
    private const SHAPE_IDS = [
        'smithy.example#GetRecordInput' => true,
        'smithy.example#GetRecordOutput' => true
    ];

    public function __construct(
        private PhpSymbolProviderInterface $delegate
    ) {}

    public function toPhpType(string $shapeId): PhpType
    {
        return isset(self::SHAPE_IDS[$shapeId])
            ? new PhpType(
                typeHint: 'Record',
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
        if (!isset(self::SHAPE_IDS[$shapeId])) {
            return $this->delegate->toClassName($shapeId);
        }

        return (string) \preg_replace(
            '/\\\\GetRecord(?:Input|Output)$/',
            '\\\\Record',
            $this->delegate->toClassName($shapeId)
        );
    }

    public function toShortClassName(string $shapeId): string
    {
        return isset(self::SHAPE_IDS[$shapeId])
            ? 'Record'
            : $this->delegate->toShortClassName($shapeId);
    }
}
