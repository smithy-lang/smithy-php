<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * A node in an endpoint-rules expression tree.
 *
 * Nodes are immutable. Build them with the named constructors. Each kind
 * uses these fields:
 *
 *  - Lit: `value`.
 *  - Reg: `index`.
 *  - Concat: `children` are the parts.
 *  - Access: `children[0]` is the target and `steps` is the path. A string
 *    step reads a key. An integer step reads a list index, and a negative
 *    one counts from the end. A missing step yields null.
 *  - Call: `name` is the function and `children` are the arguments.
 *  - ListOf: `children` are the items.
 *  - MapOf: `children` are the values keyed by map key.
 *
 * {@see ExprLowering} turns a tree into closures and {@see SourceEmitter}
 * turns it into PHP source.
 *
 * @internal
 */
final readonly class Expr
{
    /**
     * @param array<array-key, Expr> $children
     * @param list<string|int> $steps
     */
    private function __construct(
        public ExprType $type,
        public mixed $value = null,
        public int $index = 0,
        public string $name = '',
        public array $children = [],
        public array $steps = []
    ) {}

    public static function lit(mixed $value): self
    {
        return new self(ExprType::Lit, value: $value);
    }

    public static function reg(int $index): self
    {
        return new self(ExprType::Reg, index: $index);
    }

    /**
     * @param list<Expr> $parts
     */
    public static function concat(array $parts): self
    {
        return new self(ExprType::Concat, children: $parts);
    }

    /**
     * @param list<string|int> $steps
     */
    public static function access(self $target, array $steps): self
    {
        return new self(ExprType::Access, children: [$target], steps: $steps);
    }

    /**
     * @param list<Expr> $args
     */
    public static function call(string $name, array $args): self
    {
        return new self(ExprType::Call, name: $name, children: $args);
    }

    /**
     * @param list<Expr> $items
     */
    public static function listOf(array $items): self
    {
        return new self(ExprType::ListOf, children: $items);
    }

    /**
     * @param array<string, Expr> $entries
     */
    public static function mapOf(array $entries): self
    {
        return new self(ExprType::MapOf, children: $entries);
    }

    /**
     * Return the target of an Access node.
     */
    public function target(): self
    {
        return $this->children[0];
    }

    public function isLit(): bool
    {
        return $this->type === ExprType::Lit;
    }

    public function isReg(): bool
    {
        return $this->type === ExprType::Reg;
    }
}
