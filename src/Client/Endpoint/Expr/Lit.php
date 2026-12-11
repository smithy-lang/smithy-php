<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A constant value: string, number, boolean, null, or a constant array.
 *
 * @internal
 */
final readonly class Lit implements Expr
{
    public function __construct(public mixed $value) {}
}
