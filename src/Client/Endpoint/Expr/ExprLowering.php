<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

use Smithy\Client\Endpoint\Bytecode\RulesEvaluationException;
use Smithy\Client\Endpoint\Bytecode\RulesFunctionInterface;
use Smithy\Core\Endpoint\Endpoint;

/**
 * Resolve endpoints from an {@see ExprRuleset} through nested closures.
 *
 * Each condition and result lowers to a closure over the register list on
 * first use, and the closure is cached. Creating the resolver does no
 * per-node work. Common shapes such as `isSet(param)` and
 * `stringEquals(param, "x")` lower to a single closure with no child calls.
 *
 * The evaluator validates parameters like the bytecode evaluator does,
 * walks the decision diagram, and runs the selected result closure.
 *
 * @phpstan-import-type Result from ExprRuleset
 *
 * @internal
 */
final class ExprLowering
{
    /** @var array<int, \Closure(array<int, mixed>): mixed> */
    private array $conditions = [];

    /** @var array<int, \Closure(array<int, mixed>): Endpoint> */
    private array $results = [];

    /** @var list<mixed> Initial register values. */
    private readonly array $defaults;

    /**
     * @param array<string, RulesFunctionInterface> $functions
     * @param array<string, string> $authSchemeIds Raw auth scheme names
     *     mapped to canonical shape IDs.
     * @param bool $eager Lower every condition and result now. This exists
     *     to compare against lazy lowering.
     */
    public function __construct(
        private readonly ExprRuleset $ruleset,
        private readonly array $functions,
        private readonly array $authSchemeIds = [],
        bool $eager = false
    ) {
        $defaults = [];
        foreach ($ruleset->registers as $def) {
            $defaults[] = $def['default'];
        }
        $this->defaults = $defaults;

        if ($eager) {
            for ($i = 0; $i < $ruleset->conditionCount(); $i++) {
                $this->lowerCondition($i);
            }
            for ($i = 0; $i < $ruleset->resultCount(); $i++) {
                $this->lowerResult($i);
            }
        }
    }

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

        $nodes = $ruleset->nodes();
        $ref = $ruleset->root;
        $offset = ExprRuleset::RESULT_OFFSET;
        while (($ref > 1 && $ref < $offset) || ($ref < -1 && $ref > -$offset)) {
            $base = ($ref > 0 ? $ref - 1 : -$ref - 1) * 3;
            $cond = $nodes[$base];
            $fn = $this->conditions[$cond] ?? $this->lowerCondition($cond);
            $value = $fn($regs);
            $assign = $ruleset->condition($cond)['assign'];
            if ($assign !== null) {
                $regs[$assign] = $value;
            }
            $take = ($value !== null && $value !== false) !== ($ref < 0);
            $ref = $take ? $nodes[$base + 1] : $nodes[$base + 2];
        }

        $index = $ref - $offset;
        if ($index < 1 || $index > $ruleset->resultCount()) {
            throw new RulesEvaluationException(
                'No endpoint matched the supplied parameters'
            );
        }
        $result = $this->results[$index - 1] ?? $this->lowerResult($index - 1);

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

    /**
     * @return \Closure(array<int, mixed>): mixed
     */
    private function lowerCondition(int $index): \Closure
    {
        return $this->conditions[$index] = $this->expr(
            $this->ruleset->condition($index)['expr']
        );
    }

    /**
     * @return \Closure(array<int, mixed>): Endpoint
     */
    private function lowerResult(int $index): \Closure
    {
        return $this->results[$index] = $this->result(
            $this->ruleset->result($index)
        );
    }

    /**
     * @param Result $result
     *
     * @return \Closure(array<int, mixed>): Endpoint
     */
    private function result(array $result): \Closure
    {
        $value = $this->expr($result['value']);
        if ($result['isError']) {
            return static function (array $r) use ($value): Endpoint {
                throw new RulesEvaluationException((string) $value($r));
            };
        }

        $headers = $result['headers'] === null
            ? null
            : $this->expr($result['headers']);
        $properties = $result['properties'] === null
            ? null
            : $this->expr($result['properties']);
        $ids = $this->authSchemeIds;

        return static function (array $r) use (
            $value,
            $headers,
            $properties,
            $ids
        ): Endpoint {
            $props = $properties === null ? [] : $properties($r);
            $props = \is_array($props) ? $props : [];

            return new Endpoint(
                url: ExprRuntime::url($value($r)),
                authSchemes: ExprRuntime::authSchemes($props, $ids),
                headers: $headers === null
                    ? []
                    : ExprRuntime::headers($headers($r)),
                properties: $props
            );
        };
    }

    /**
     * @return \Closure(array<int, mixed>): mixed
     */
    private function expr(Expr $expr): \Closure
    {
        return match ($expr->type) {
            ExprType::Lit => $this->lit($expr->value),
            ExprType::Reg => $this->reg($expr->index),
            ExprType::Concat => $this->concat($expr),
            ExprType::Access => $this->access($expr),
            ExprType::ListOf => $this->list($expr),
            ExprType::MapOf => $this->map($expr),
            ExprType::Call => $this->call($expr)
        };
    }

    /**
     * @return \Closure(array<int, mixed>): mixed
     */
    private function lit(mixed $value): \Closure
    {
        return static fn(array $r): mixed => $value;
    }

    /**
     * @return \Closure(array<int, mixed>): mixed
     */
    private function reg(int $index): \Closure
    {
        return static fn(array $r): mixed => $r[$index];
    }

    /**
     * @return \Closure(array<int, mixed>): mixed
     */
    private function concat(Expr $concat): \Closure
    {
        // Literal and register parts need no child closure.
        $simple = true;
        $meta = [];
        $closures = [];
        foreach ($concat->children as $part) {
            if ($part->isLit()) {
                $meta[] = [false, $part->value];
            } elseif ($part->isReg()) {
                $meta[] = [true, $part->index];
            } else {
                $simple = false;
            }
            $closures[] = $this->expr($part);
        }

        if ($simple) {
            return static function (array $r) use ($meta): string {
                $out = '';
                foreach ($meta as [$isReg, $value]) {
                    $out .= $isReg ? $r[$value] : $value;
                }

                return $out;
            };
        }

        return static function (array $r) use ($closures): string {
            $out = '';
            foreach ($closures as $closure) {
                $out .= $closure($r);
            }

            return $out;
        };
    }

    /**
     * @return \Closure(array<int, mixed>): mixed
     */
    private function access(Expr $access): \Closure
    {
        $steps = $access->steps;
        $target = $access->target();
        if ($target->isReg() && \count($steps) === 1) {
            $index = $target->index;
            $step = $steps[0];
            if (\is_string($step) || $step >= 0) {
                return static function (array $r) use ($index, $step): mixed {
                    $t = $r[$index];

                    return \is_array($t) ? ($t[$step] ?? null) : null;
                };
            }
        }

        $inner = $this->expr($target);

        return static fn(array $r): mixed => ExprRuntime::path(
            $inner($r),
            $steps
        );
    }

    /**
     * @return \Closure(array<int, mixed>): mixed
     */
    private function list(Expr $list): \Closure
    {
        $items = \array_map($this->expr(...), $list->children);

        return static function (array $r) use ($items): array {
            $out = [];
            foreach ($items as $item) {
                $out[] = $item($r);
            }

            return $out;
        };
    }

    /**
     * @return \Closure(array<int, mixed>): mixed
     */
    private function map(Expr $map): \Closure
    {
        $entries = \array_map($this->expr(...), $map->children);

        return static function (array $r) use ($entries): array {
            $out = [];
            foreach ($entries as $key => $entry) {
                $out[$key] = $entry($r);
            }

            return $out;
        };
    }

    /**
     * @return \Closure(array<int, mixed>): mixed
     */
    private function call(Expr $call): \Closure
    {
        $args = $call->children;
        $n = \count($args);

        switch ($call->name) {
            case 'isSet':
                if ($args[0]->isReg()) {
                    $i = $args[0]->index;

                    return static fn(array $r): bool => $r[$i] !== null;
                }
                $a = $this->expr($args[0]);

                return static fn(array $r): bool => $a($r) !== null;

            case 'not':
                $a = $this->expr($args[0]);

                return static fn(array $r): bool => $a($r) !== true;

            case 'booleanEquals':
                if ($args[0]->isReg()
                    && $args[1]->isLit()
                    && \is_bool($args[1]->value)
                ) {
                    $i = $args[0]->index;
                    $v = $args[1]->value;

                    return static fn(array $r): bool => $r[$i] === $v;
                }
                [$a, $b] = [$this->expr($args[0]), $this->expr($args[1])];

                return static fn(array $r): bool
                    => ExprRuntime::booleanEquals($a($r), $b($r));

            case 'stringEquals':
                if ($args[0]->isReg()
                    && $args[1]->isLit()
                    && \is_string($args[1]->value)
                ) {
                    $i = $args[0]->index;
                    $v = $args[1]->value;

                    return static fn(array $r): bool => $r[$i] === $v;
                }
                [$a, $b] = [$this->expr($args[0]), $this->expr($args[1])];

                return static fn(array $r): bool
                    => ExprRuntime::stringEquals($a($r), $b($r));

            case 'substring':
                if ($n === 4) {
                    [$a, $b, $c, $d] = \array_map($this->expr(...), $args);

                    return static fn(array $r): ?string
                        => ExprRuntime::substring(
                            $a($r),
                            $b($r),
                            $c($r),
                            $d($r)
                        );
                }
                break;

            case 'uriEncode':
                $a = $this->expr($args[0]);

                return static fn(array $r): ?string
                    => ExprRuntime::uriEncode($a($r));

            case 'isValidHostLabel':
                [$a, $b] = [$this->expr($args[0]), $this->expr($args[1])];

                return static fn(array $r): bool
                    => ExprRuntime::isValidHostLabel($a($r), $b($r));

            case 'parseURL':
                $a = $this->expr($args[0]);

                return static fn(array $r): ?array
                    => ExprRuntime::parseUrl($a($r));

            case 'ite':
                [$a, $b, $c] = \array_map($this->expr(...), $args);

                return static fn(array $r): mixed
                    => $a($r) === true ? $b($r) : $c($r);

            case 'coalesce':
                $all = \array_map($this->expr(...), $args);
                $last = $all[\count($all) - 1];
                $all = \array_slice($all, 0, -1);

                return static function (array $r) use ($all, $last): mixed {
                    foreach ($all as $item) {
                        $v = $item($r);
                        if ($v !== null) {
                            return $v;
                        }
                    }

                    return $last($r);
                };
        }

        $fn = $this->functions[$call->name];
        $all = \array_map($this->expr(...), $args);
        if ($fn->getArgumentCount() === -1 || $n > 3) {
            return static function (array $r) use ($fn, $all): mixed {
                $values = [];
                foreach ($all as $item) {
                    $values[] = $item($r);
                }

                return $fn->apply($values);
            };
        }

        return match ($n) {
            0 => static fn(array $r): mixed => $fn->apply0(),
            1 => static fn(array $r): mixed => $fn->apply1($all[0]($r)),
            2 => static fn(array $r): mixed => $fn->apply2(
                $all[0]($r),
                $all[1]($r)
            ),
            default => static fn(array $r): mixed => $fn->apply3(
                $all[0]($r),
                $all[1]($r),
                $all[2]($r)
            )
        };
    }
}
