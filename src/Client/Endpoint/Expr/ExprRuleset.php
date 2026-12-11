<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

use Smithy\Client\Endpoint\Bytecode\Compiler\BddCompiler;

/**
 * An endpoint ruleset: registers, a decision diagram, and lazily built
 * condition and result expression trees.
 *
 * Each condition and result is compiled to an {@see Expr} tree on first
 * access and cached. The BDD node table is decoded on first access.
 *
 * Result reference `RESULT_OFFSET + n` selects result `n - 1`. Reference
 * `RESULT_OFFSET` is the implicit no-match result.
 *
 * A condition holds when its expression is neither null nor false, and it
 * stores its value in the `assign` register when one is given. A result is
 * either an error message in `value`, or an endpoint whose URL is `value`.
 *
 * @phpstan-type Condition array{expr: Expr, assign: int|null}
 * @phpstan-type Result array{
 *     isError: bool,
 *     value: Expr,
 *     headers: Expr|null,
 *     properties: Expr|null
 * }
 *
 * @internal
 */
final class ExprRuleset
{
    public const RESULT_OFFSET = 100_000_000;

    /** @var array<int, Condition> */
    private array $conditionCache = [];

    /** @var array<int, Result> */
    private array $resultCache = [];

    /** @var list<int>|null */
    private ?array $nodes = null;

    /**
     * @param list<array{
     *     name:string,
     *     builtIn:?string,
     *     default:mixed,
     *     required:bool,
     *     type:string
     * }> $registers
     * @param array<string, int> $inputs Parameter name to register index.
     * @param list<array<string, mixed>> $rawConditions
     * @param list<array<string, mixed>> $rawResults
     */
    public function __construct(
        public readonly array $registers,
        public readonly array $inputs,
        private readonly array $rawConditions,
        private readonly array $rawResults,
        private readonly string $nodeBlob,
        private readonly int $nodeCount,
        public readonly int $root,
        private readonly ExprCompiler $compiler
    ) {}

    public function conditionCount(): int
    {
        return \count($this->rawConditions);
    }

    public function resultCount(): int
    {
        return \count($this->rawResults);
    }

    /**
     * @return Condition
     */
    public function condition(int $index): array
    {
        return $this->conditionCache[$index]
            ??= $this->compiler->compileCondition($this->rawConditions[$index]);
    }

    /**
     * @param int $index Zero-based index into the modeled results.
     *
     * @return Result
     */
    public function result(int $index): array
    {
        return $this->resultCache[$index]
            ??= $this->compiler->compileResult($this->rawResults[$index]);
    }

    /**
     * Return contiguous `[condition, high, low]` triples.
     *
     * @return list<int>
     */
    public function nodes(): array
    {
        return $this->nodes
            ??= BddCompiler::decodeNodes($this->nodeBlob, $this->nodeCount);
    }
}
