<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * An endpoint ruleset as expression trees plus its decision diagram.
 *
 * Result reference `RESULT_OFFSET + n` selects `results[n - 1]`. Reference
 * `RESULT_OFFSET` is the implicit no-match result.
 *
 * @internal
 */
final readonly class ExprRuleset
{
    public const RESULT_OFFSET = 100_000_000;

    /**
     * @param list<array{
     *     name:string,
     *     builtIn:?string,
     *     default:mixed,
     *     required:bool,
     *     type:string
     * }> $registers
     * @param array<string, int> $inputs Parameter name to register index.
     * @param list<ExprCondition> $conditions
     * @param list<ExprResult> $results
     * @param list<int> $nodes Contiguous `[condition, high, low]` triples.
     */
    public function __construct(
        public array $registers,
        public array $inputs,
        public array $conditions,
        public array $results,
        public array $nodes,
        public int $root
    ) {}
}
