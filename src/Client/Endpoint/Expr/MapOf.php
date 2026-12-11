<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A map whose values are expressions.
 *
 * @internal
 */
final readonly class MapOf implements Expr
{
    /**
     * @param array<string, Expr> $entries
     */
    public function __construct(public array $entries) {}
}
