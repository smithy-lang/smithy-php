<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A string template: the parts are concatenated, and null becomes ''.
 *
 * @internal
 */
final readonly class Concat implements Expr
{
    /**
     * @param list<Expr> $parts
     */
    public function __construct(public array $parts) {}
}
