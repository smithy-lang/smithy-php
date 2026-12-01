<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Integration\Utils;

use Smithy\Codegen\Integration\AbstractCodegenIntegration;

final class SortableIntegration extends AbstractCodegenIntegration
{
    /**
     * @param list<string> $before
     * @param list<string> $after
     */
    public function __construct(
        private readonly string $integrationName,
        private readonly int $integrationPriority = 0,
        private readonly array $before = [],
        private readonly array $after = []
    ) {}

    public function name(): string
    {
        return $this->integrationName;
    }

    public function priority(): int
    {
        return $this->integrationPriority;
    }

    public function runBefore(): array
    {
        return $this->before;
    }

    public function runAfter(): array
    {
        return $this->after;
    }
}
