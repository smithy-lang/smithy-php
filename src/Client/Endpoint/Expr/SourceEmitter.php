<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

use Smithy\Client\Endpoint\Bytecode\RulesFunctionInterface;

/**
 * Emit an {@see ExprRuleset} as a PHP class with a `resolve()` method.
 *
 * Registers become local variables and each BDD node becomes a labeled
 * block that tests its condition and jumps with `goto`. Each result becomes
 * a labeled block that returns an endpoint or throws. Standard functions
 * are inlined. Other functions are looked up once in the constructor
 * through their owning registry class.
 *
 * @internal
 */
final class SourceEmitter
{
    private const BOOLEAN_FUNCTIONS = [
        'isSet' => true,
        'not' => true,
        'booleanEquals' => true,
        'stringEquals' => true,
        'isValidHostLabel' => true
    ];

    /** @var array<string, int> */
    private array $slots = [];

    /** @var list<string> */
    private array $slotNames = [];

    /** Whether registers live in an array passed between state methods. */
    private bool $split = false;

    /**
     * @param array<string, RulesFunctionInterface> $functions
     */
    public function __construct(private readonly array $functions) {}

    /**
     * Return the PHP source of a resolver class.
     *
     * @param string $namespace Namespace of the emitted class.
     * @param string $class Short name of the emitted class.
     * @param bool $split Emit one method per BDD state and per result
     *     instead of one method with `goto` labels.
     */
    public function emit(
        ExprRuleset $ruleset,
        string $namespace,
        string $class,
        bool $split = false
    ): string
    {
        $this->resetSlots();
        $this->split = $split;

        $body = $this->prologue($ruleset);
        $methods = '';
        if ($split) {
            [$entry, $methods] = $this->splitDiagram($ruleset);
            $body .= $entry;
        } else {
            $body .= $this->diagram($ruleset);
        }

        $props = '';
        $init = '';
        foreach ($this->slotNames as $slot => $name) {
            $registry = $this->functions[$name]->getRegistryClass();
            $props .= "    private readonly RulesFunctionInterface \$f{$slot};\n";
            $init .= "        \$this->f{$slot} = \\{$registry}::get("
                . self::lit($name) . ");\n";
        }

        return "<?php\n\n"
            . "/*\n"
            . " * Copyright Amazon.com, Inc. or its affiliates."
            . " All Rights Reserved.\n"
            . " * SPDX-License-Identifier: Apache-2.0\n"
            . " */\n\n"
            . "declare(strict_types=1);\n\n"
            . "namespace {$namespace};\n\n"
            . "use Smithy\\Client\\Endpoint\\Bytecode\\"
            . "RulesEvaluationException;\n"
            . "use Smithy\\Client\\Endpoint\\Bytecode\\"
            . "RulesFunctionInterface;\n"
            . "use Smithy\\Client\\Endpoint\\Expr\\EmittedResolverInterface;\n"
            . "use Smithy\\Client\\Endpoint\\Expr\\ExprRuntime;\n"
            . "use Smithy\\Core\\Endpoint\\Endpoint;\n\n"
            . "/**\n * Generated endpoint resolver.\n *\n"
            . " * @generated Do not edit.\n */\n"
            . "final class {$class} implements EmittedResolverInterface\n{\n"
            . $props
            . ($props === '' ? '' : "\n")
            . "    /**\n"
            . "     * @param array<string, string> \$authSchemeIds\n"
            . "     */\n"
            . "    public function __construct(\n"
            . "        private readonly array \$authSchemeIds = []\n"
            . "    ) {\n"
            . $init
            . "    }\n\n"
            . "    /**\n"
            . "     * @param array<string, mixed> \$params\n"
            . "     */\n"
            . "    public function resolve(array \$params): Endpoint\n"
            . "    {\n"
            . $body
            . "    }\n"
            . $methods
            . "}\n";
    }

    private function reg(int $index): string
    {
        return $this->split ? "\$r[{$index}]" : "\$r{$index}";
    }

    private function resetSlots(): void
    {
        $this->slots = [];
        $this->slotNames = [];
    }

    private function prologue(ExprRuleset $ruleset): string
    {
        $out = '';
        $inputNames = \array_flip($ruleset->inputs);
        $cells = [];
        foreach (\array_keys($ruleset->registers) as $reg) {
            if (isset($inputNames[$reg])) {
                $default = self::lit($ruleset->registers[$reg]['default']);
                $value = '$params[' . self::lit($inputNames[$reg])
                    . "] ?? {$default}";
            } else {
                $value = 'null';
            }
            if ($this->split) {
                $cells[] = "{$reg} => {$value}";
            } else {
                $out .= "        \$r{$reg} = {$value};\n";
            }
        }
        if ($this->split) {
            $out .= "        \$r = [\n            "
                . \implode(",\n            ", $cells) . "\n        ];\n";
        }

        foreach ($ruleset->inputs as $name => $reg) {
            $def = $ruleset->registers[$reg];
            $var = $this->reg($reg);
            if ($def['required']) {
                $message = "Required endpoint parameter {$name} must not be null.";
                $out .= "        if ({$var} === null) {\n"
                    . "            throw new \\InvalidArgumentException("
                    . self::lit($message) . ");\n        }\n";
            }
            $test = match ($def['type']) {
                'any' => null,
                'boolean' => "!\\is_bool({$var})",
                'string' => "!\\is_string({$var})",
                'stringarray' => "!\\is_array({$var})"
                    . " || !ExprRuntime::isStringList({$var})",
                default => 'true'
            };
            if ($test !== null) {
                $message = "Endpoint parameter {$name} must be of type "
                    . "{$def['type']}.";
                $out .= "        if ({$var} !== null && ({$test})) {\n"
                    . "            throw new \\InvalidArgumentException("
                    . self::lit($message) . ");\n        }\n";
            }
        }

        return $out . "\n";
    }

    private function diagram(ExprRuleset $ruleset): string
    {
        $offset = ExprRuleset::RESULT_OFFSET;
        $nodes = $ruleset->nodes();
        $out = '';
        $usedResults = [];
        $noMatch = false;
        $visited = [];

        $target = function (int $ref) use (
            $offset,
            &$usedResults,
            &$noMatch
        ): string {
            if ($ref >= $offset + 1) {
                $usedResults[$ref - $offset] = true;

                return 'R' . ($ref - $offset);
            }
            if ($ref >= $offset || $ref === 1 || $ref === -1) {
                $noMatch = true;

                return 'NOMATCH';
            }

            return $ref > 0 ? "L{$ref}" : 'LN' . -$ref;
        };
        $isNode = static fn(int $ref): bool
            => ($ref > 1 && $ref < $offset) || ($ref < -1 && $ref > -$offset);

        $first = $target($ruleset->root);
        $stack = [$ruleset->root];
        if (!$isNode($ruleset->root)) {
            $out .= "        goto {$first};\n";
        }
        while ($stack !== []) {
            $ref = \array_pop($stack);
            if (!$isNode($ref) || isset($visited[$ref])) {
                continue;
            }
            $visited[$ref] = true;
            $base = (($ref > 0 ? $ref : -$ref) - 1) * 3;
            $condition = $ruleset->condition($nodes[$base]);
            $true = $nodes[$base + ($ref > 0 ? 1 : 2)];
            $false = $nodes[$base + ($ref > 0 ? 2 : 1)];

            $out .= '        ' . $target($ref) . ":\n";
            if ($condition->assign === null) {
                $expr = $this->expr($condition->expr);
                $test = isset(self::BOOLEAN_FUNCTIONS[
                    $condition->expr instanceof Call
                        ? $condition->expr->fn
                        : ''
                ])
                    ? $expr
                    : "({$expr} ?? false) !== false";
            } else {
                $var = $this->reg($condition->assign);
                $out .= "        {$var} = " . $this->expr($condition->expr)
                    . ";\n";
                $test = "{$var} !== null && {$var} !== false";
            }

            $fallsToFalse = $isNode($false) && !isset($visited[$false]);
            $fallsToTrue = $isNode($true) && !isset($visited[$true]);
            if ($fallsToFalse || !$fallsToTrue) {
                $out .= "        if ({$test}) {\n            goto "
                    . $target($true) . ";\n        }\n";
                if (!$fallsToFalse) {
                    $out .= '        goto ' . $target($false) . ";\n";
                }
                $stack[] = $true;
                $stack[] = $false;
            } else {
                $out .= "        if (!({$test})) {\n            goto "
                    . $target($false) . ";\n        }\n";
                $stack[] = $false;
                $stack[] = $true;
            }
        }

        if ($noMatch) {
            $out .= "        NOMATCH:\n"
                . "        throw new RulesEvaluationException(\n"
                . "            'No endpoint matched the supplied parameters'\n"
                . "        );\n";
        }
        \ksort($usedResults);
        foreach (\array_keys($usedResults) as $n) {
            $out .= "        R{$n}:\n"
                . $this->result($ruleset->result($n - 1));
        }

        return $out;
    }

    /**
     * Emit the entry call, then one method per reachable state and result.
     *
     * @return array{0:string, 1:string} The tail of `resolve()` and the
     *     extra methods.
     */
    private function splitDiagram(ExprRuleset $ruleset): array
    {
        $offset = ExprRuleset::RESULT_OFFSET;
        $nodes = $ruleset->nodes();
        $usedResults = [];
        $noMatch = false;
        $target = function (int $ref) use (
            $offset,
            &$usedResults,
            &$noMatch
        ): string {
            if ($ref >= $offset + 1) {
                $usedResults[$ref - $offset] = true;

                return '$this->r' . ($ref - $offset) . '($r)';
            }
            if ($ref >= $offset || $ref === 1 || $ref === -1) {
                $noMatch = true;

                return '$this->noMatch()';
            }

            return '$this->' . ($ref > 0 ? "n{$ref}" : 'm' . -$ref) . '($r)';
        };
        $isNode = static fn(int $ref): bool
            => ($ref > 1 && $ref < $offset) || ($ref < -1 && $ref > -$offset);

        $entry = '        return ' . $target($ruleset->root) . ";\n";
        $methods = '';
        $visited = [];
        $stack = [$ruleset->root];
        while ($stack !== []) {
            $ref = \array_pop($stack);
            if (!$isNode($ref) || isset($visited[$ref])) {
                continue;
            }
            $visited[$ref] = true;
            $base = (($ref > 0 ? $ref : -$ref) - 1) * 3;
            $condition = $ruleset->condition($nodes[$base]);
            $true = $nodes[$base + ($ref > 0 ? 1 : 2)];
            $false = $nodes[$base + ($ref > 0 ? 2 : 1)];

            $body = '';
            if ($condition->assign === null) {
                $expr = $this->expr($condition->expr);
                $test = isset(self::BOOLEAN_FUNCTIONS[
                    $condition->expr instanceof Call
                        ? $condition->expr->fn
                        : ''
                ])
                    ? $expr
                    : "({$expr} ?? false) !== false";
            } else {
                $var = $this->reg($condition->assign);
                $body .= "        {$var} = " . $this->expr($condition->expr)
                    . ";\n";
                $test = "{$var} !== null && {$var} !== false";
            }
            $body .= "        if ({$test}) {\n            return "
                . $target($true) . ";\n        }\n\n        return "
                . $target($false) . ";\n";
            $name = $ref > 0 ? "n{$ref}" : 'm' . -$ref;
            $methods .= "\n    /**\n     * @param array<int, mixed> \$r\n"
                . "     */\n    private function {$name}(array &\$r): Endpoint\n"
                . "    {\n{$body}    }\n";
            $stack[] = $true;
            $stack[] = $false;
        }

        \ksort($usedResults);
        foreach (\array_keys($usedResults) as $n) {
            $methods .= "\n    /**\n     * @param array<int, mixed> \$r\n"
                . "     */\n    private function r{$n}(array \$r): Endpoint\n"
                . "    {\n" . $this->result($ruleset->result($n - 1))
                . "    }\n";
        }
        if ($noMatch) {
            $methods .= "\n    private function noMatch(): never\n    {\n"
                . "        throw new RulesEvaluationException(\n"
                . "            'No endpoint matched the supplied parameters'\n"
                . "        );\n    }\n";
        }

        return [$entry, $methods];
    }

    private function result(ExprResult $result): string
    {
        $value = $this->expr($result->value);
        if ($result->isError) {
            return "        throw new RulesEvaluationException((string) ("
                . "{$value}));\n";
        }

        $out = '';
        $authSchemes = '[]';
        $properties = '[]';
        if ($result->properties !== null) {
            $out .= '        $p = ' . $this->expr($result->properties)
                . ";\n";
            $authSchemes = 'ExprRuntime::authSchemes($p, '
                . '$this->authSchemeIds)';
            $properties = '$p';
        }
        $headers = '[]';
        if ($result->headers instanceof Lit) {
            $headers = self::lit(ExprRuntime::headers($result->headers->value));
        } elseif ($result->headers !== null) {
            $headers = 'ExprRuntime::headers('
                . $this->expr($result->headers) . ')';
        }
        $url = $result->value instanceof Lit
            || $result->value instanceof Concat
                ? $value
                : "ExprRuntime::url({$value})";

        return $out . "        return new Endpoint(\n"
            . "            url: {$url},\n"
            . "            authSchemes: {$authSchemes},\n"
            . "            headers: {$headers},\n"
            . "            properties: {$properties}\n"
            . "        );\n";
    }

    private function expr(Expr $expr): string
    {
        return match (true) {
            $expr instanceof Lit => self::lit($expr->value),
            $expr instanceof Reg => $this->reg($expr->index),
            $expr instanceof Concat => $this->concat($expr),
            $expr instanceof Access => $this->access($expr),
            $expr instanceof ListOf => '[' . \implode(
                ', ',
                \array_map($this->expr(...), $expr->items)
            ) . ']',
            $expr instanceof MapOf => $this->map($expr),
            $expr instanceof Call => $this->call($expr),
            default => throw new \InvalidArgumentException(
                'Unsupported expression ' . $expr::class
            )
        };
    }

    private function concat(Concat $concat): string
    {
        $parts = [];
        foreach ($concat->parts as $part) {
            $text = $this->expr($part);
            $parts[] = $part instanceof Lit || $part instanceof Reg
                ? $text
                : "({$text})";
        }

        return \implode(' . ', $parts);
    }

    private function map(MapOf $map): string
    {
        $items = [];
        foreach ($map->entries as $key => $entry) {
            $items[] = self::lit($key) . ' => ' . $this->expr($entry);
        }

        return '[' . \implode(', ', $items) . ']';
    }

    private function access(Access $access): string
    {
        $target = $this->expr($access->target);
        $steps = $access->steps;
        if ($access->target instanceof Reg) {
            $allKeys = true;
            foreach ($steps as $step) {
                if (!\is_string($step) || \is_numeric($step)) {
                    $allKeys = false;
                }
            }
            if ($allKeys) {
                $chain = '';
                foreach ($steps as $step) {
                    $chain .= '[' . self::lit($step) . ']';
                }

                return "({$target}{$chain} ?? null)";
            }
            if (\count($steps) === 1 && \is_int($steps[0]) && $steps[0] >= 0) {
                return "(\\is_array({$target}) ? ({$target}["
                    . $steps[0] . "] ?? null) : null)";
            }
        }

        return "ExprRuntime::path({$target}, " . self::lit($steps) . ')';
    }

    private function call(Call $call): string
    {
        $args = \array_map($this->expr(...), $call->args);
        $first = $call->args[0] ?? null;

        switch ($call->fn) {
            case 'isSet':
                return "({$args[0]} !== null)";
            case 'not':
                return "({$args[0]} !== true)";
            case 'booleanEquals':
            case 'stringEquals':
                $isBool = $call->fn === 'booleanEquals';
                if ($first instanceof Reg) {
                    $type = $isBool ? 'is_bool' : 'is_string';
                    $second = $call->args[1];
                    if ($second instanceof Lit
                        && \is_scalar($second->value)
                        && ($isBool ? \is_bool($second->value)
                            : \is_string($second->value))
                    ) {
                        return "({$args[0]} === {$args[1]})";
                    }

                    return "(\\{$type}({$args[0]}) && {$args[0]} === "
                        . "{$args[1]})";
                }

                return 'ExprRuntime::' . $call->fn
                    . "({$args[0]}, {$args[1]})";
            case 'substring':
                if (\count($args) === 4) {
                    return 'ExprRuntime::substring(' . \implode(', ', $args)
                        . ')';
                }
                break;
            case 'uriEncode':
                return "ExprRuntime::uriEncode({$args[0]})";
            case 'isValidHostLabel':
                return "ExprRuntime::isValidHostLabel({$args[0]}, {$args[1]})";
            case 'parseURL':
                return "ExprRuntime::parseUrl({$args[0]})";
            case 'ite':
                return "({$args[0]} === true ? ({$args[1]}) : ({$args[2]}))";
            case 'coalesce':
                return '(' . \implode(
                    ' ?? ',
                    \array_map(static fn(string $a): string => "({$a})", $args)
                ) . ')';
        }

        $slot = $this->slots[$call->fn] ?? null;
        if ($slot === null) {
            $slot = \count($this->slotNames);
            $this->slots[$call->fn] = $slot;
            $this->slotNames[] = $call->fn;
        }
        $count = \count($args);
        $fn = $this->functions[$call->fn];
        if ($fn->getArgumentCount() === -1 || $count > 3) {
            return "\$this->f{$slot}->apply([" . \implode(', ', $args) . '])';
        }

        return "\$this->f{$slot}->apply{$count}(" . \implode(', ', $args)
            . ')';
    }

    /**
     * Export a PHP value as compact source.
     */
    private static function lit(mixed $value): string
    {
        if (!\is_array($value)) {
            return \var_export($value, true);
        }
        $items = [];
        $isList = \array_is_list($value);
        foreach ($value as $key => $item) {
            $items[] = ($isList ? '' : self::lit($key) . ' => ')
                . self::lit($item);
        }

        return '[' . \implode(', ', $items) . ']';
    }
}
