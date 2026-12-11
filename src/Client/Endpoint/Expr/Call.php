<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A call to a rules function by name.
 *
 * @internal
 */
final readonly class Call implements Expr
{
    /**
     * @param list<Expr> $args
     */
    public function __construct(
        public string $fn,
        public array $args
    ) {}
}
