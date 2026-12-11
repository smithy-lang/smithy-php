<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A read of an endpoint parameter or an assigned condition variable.
 *
 * @internal
 */
final readonly class Reg implements Expr
{
    public function __construct(
        public int $index,
        public string $name
    ) {}
}
