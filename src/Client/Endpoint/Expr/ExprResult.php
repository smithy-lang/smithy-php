<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A BDD result: an error message or an endpoint description.
 *
 * @internal
 */
final readonly class ExprResult
{
    /**
     * @param Expr $value Error message, or endpoint URL.
     */
    public function __construct(
        public bool $isError,
        public Expr $value,
        public ?Expr $headers,
        public ?Expr $properties
    ) {}
}
