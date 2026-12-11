<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A property or index path read from an array value.
 *
 * A string step reads a key. An integer step reads a list index, and a
 * negative integer counts from the end. A missing step yields null.
 *
 * @internal
 */
final readonly class Access implements Expr
{
    /**
     * @param list<string|int> $steps
     */
    public function __construct(
        public Expr $target,
        public array $steps
    ) {}
}
