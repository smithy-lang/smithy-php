<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A BDD condition: an expression and an optional register to assign.
 *
 * The condition holds when the value is neither null nor false.
 *
 * @internal
 */
final readonly class ExprCondition
{
    public function __construct(
        public Expr $expr,
        public ?int $assign
    ) {}
}
