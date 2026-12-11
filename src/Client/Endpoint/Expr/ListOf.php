<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A list whose items are expressions.
 *
 * @internal
 */
final readonly class ListOf implements Expr
{
    /**
     * @param list<Expr> $items
     */
    public function __construct(public array $items) {}
}
