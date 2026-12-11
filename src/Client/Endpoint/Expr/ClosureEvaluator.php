<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

use Smithy\Client\Endpoint\Bytecode\RulesEvaluationException;
use Smithy\Core\Endpoint\Endpoint;

/**
 * Resolve endpoints by walking the BDD and calling lowered closures.
 *
 * Created by {@see ExprLowering}. The evaluator validates parameters like
 * the bytecode evaluator does, walks the decision diagram, and runs the
 * selected result closure.
 *
 * @internal
 */
final class ClosureEvaluator
{
    /**
     * @param list<mixed> $defaults Initial register values.
     * @param list<\Closure(array<int, mixed>): mixed> $conditions
     * @param list<int|null> $assigns Register assigned by each condition.
     * @param list<(\Closure(array<int, mixed>): Endpoint)|null> $results
     */
    public function __construct(
        private readonly ExprRuleset $ruleset,
        private readonly array $defaults,
        private readonly array $conditions,
        private readonly array $assigns,
        private readonly array $results
    ) {}

    /**
     * @param array<string, mixed> $params Named endpoint parameter values.
     *
     * @throws RulesEvaluationException When the ruleset returns an error or
     *                                  reaches no result.
     */
    public function evaluate(array $params): Endpoint
    {
        $ruleset = $this->ruleset;
        $regs = $this->defaults;
        $inputs = $ruleset->inputs;
        foreach ($params as $name => $value) {
            if ($value !== null && isset($inputs[$name])) {
                $regs[$inputs[$name]] = $value;
            }
        }
        $this->validate($regs);

        $nodes = $ruleset->nodes;
        $ref = $ruleset->root;
        $offset = ExprRuleset::RESULT_OFFSET;
        while (($ref > 1 && $ref < $offset) || ($ref < -1 && $ref > -$offset)) {
            $base = ($ref > 0 ? $ref - 1 : -$ref - 1) * 3;
            $cond = $nodes[$base];
            $value = ($this->conditions[$cond])($regs);
            $assign = $this->assigns[$cond];
            if ($assign !== null) {
                $regs[$assign] = $value;
            }
            $take = ($value !== null && $value !== false) !== ($ref < 0);
            $ref = $take ? $nodes[$base + 1] : $nodes[$base + 2];
        }

        $result = $ref >= $offset
            ? ($this->results[$ref - $offset] ?? null)
            : null;
        if ($result === null) {
            throw new RulesEvaluationException(
                'No endpoint matched the supplied parameters'
            );
        }

        return $result($regs);
    }

    /**
     * @param array<int, mixed> $regs
     */
    private function validate(array $regs): void
    {
        foreach ($this->ruleset->inputs as $name => $reg) {
            $def = $this->ruleset->registers[$reg];
            $value = $regs[$reg];
            if ($value === null) {
                if ($def['required']) {
                    throw new \InvalidArgumentException(
                        "Required endpoint parameter {$name} must not be null."
                    );
                }
                continue;
            }
            $valid = match ($def['type']) {
                'any' => true,
                'boolean' => \is_bool($value),
                'string' => \is_string($value),
                'stringarray' => \is_array($value)
                    && ExprRuntime::isStringList($value),
                default => false
            };
            if (!$valid) {
                throw new \InvalidArgumentException(
                    "Endpoint parameter {$name} must be of type {$def['type']}."
                );
            }
        }
    }
}
