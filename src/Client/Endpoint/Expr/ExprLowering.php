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
 * Lower an {@see ExprRuleset} into nested closures.
 *
 * Every expression becomes a closure over the register list. Closures are
 * built once and the {@see ClosureEvaluator} runs them for each request.
 * Common shapes such as `isSet(param)` and `stringEquals(param, "x")`
 * lower to a single closure with no child calls.
 *
 * @internal
 */
final class ExprLowering
{
    /**
     * @param array<string, RulesFunctionInterface> $functions
     * @param array<string, string> $authSchemeIds Raw auth scheme names
     *     mapped to canonical shape IDs.
     */
    public function __construct(
        private readonly array $functions,
        private readonly array $authSchemeIds = []
    ) {}

    public function lower(ExprRuleset $ruleset): ClosureEvaluator
    {
        $defaults = [];
        foreach ($ruleset->registers as $def) {
            $defaults[] = $def['default'];
        }

        $conditions = [];
        $assigns = [];
        foreach ($ruleset->conditions as $condition) {
            $conditions[] = $this->expr($condition->expr);
            $assigns[] = $condition->assign;
        }

        $results = [null];
        foreach ($ruleset->results as $result) {
            $results[] = $this->result($result);
        }

        return new ClosureEvaluator(
            $ruleset,
            $defaults,
            $conditions,
            $assigns,
            $results
        );
    }

    /**
     * @return \Closure(array<int, mixed>): Endpoint
     */
    private function result(ExprResult $result): \Closure
    {
        $value = $this->expr($result->value);
        if ($result->isError) {
            return static function (array $r) use ($value): Endpoint {
                throw new RulesEvaluationException((string) $value($r));
            };
        }

        $headers = $result->headers === null
            ? null
            : $this->expr($result->headers);
        $properties = $result->properties === null
            ? null
            : $this->expr($result->properties);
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
        return match (true) {
            $expr instanceof Lit => $this->lit($expr->value),
            $expr instanceof Reg => $this->reg($expr->index),
            $expr instanceof Concat => $this->concat($expr),
            $expr instanceof Access => $this->access($expr),
            $expr instanceof ListOf => $this->list($expr),
            $expr instanceof MapOf => $this->map($expr),
            $expr instanceof Call => $this->call($expr),
            default => throw new \InvalidArgumentException(
                'Unsupported expression ' . $expr::class
            )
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
    private function concat(Concat $concat): \Closure
    {
        // Literal and register parts need no child closure.
        $simple = true;
        $meta = [];
        $closures = [];
        foreach ($concat->parts as $part) {
            if ($part instanceof Lit) {
                $meta[] = [false, $part->value];
            } elseif ($part instanceof Reg) {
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
    private function access(Access $access): \Closure
    {
        $steps = $access->steps;
        $target = $access->target;
        if ($target instanceof Reg && \count($steps) === 1) {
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
    private function list(ListOf $list): \Closure
    {
        $items = \array_map($this->expr(...), $list->items);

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
    private function map(MapOf $map): \Closure
    {
        $entries = \array_map($this->expr(...), $map->entries);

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
    private function call(Call $call): \Closure
    {
        $args = $call->args;
        $n = \count($args);

        switch ($call->fn) {
            case 'isSet':
                if ($args[0] instanceof Reg) {
                    $i = $args[0]->index;

                    return static fn(array $r): bool => $r[$i] !== null;
                }
                $a = $this->expr($args[0]);

                return static fn(array $r): bool => $a($r) !== null;

            case 'not':
                $a = $this->expr($args[0]);

                return static fn(array $r): bool => $a($r) !== true;

            case 'booleanEquals':
                if ($args[0] instanceof Reg
                    && $args[1] instanceof Lit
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
                if ($args[0] instanceof Reg
                    && $args[1] instanceof Lit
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

        $fn = $this->functions[$call->fn];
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
