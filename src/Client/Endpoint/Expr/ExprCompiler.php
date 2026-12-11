<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

use Smithy\Client\Endpoint\Bytecode\RulesFunctionInterface;

/**
 * Compile a `smithy.rules#endpointBdd` trait into an {@see ExprRuleset}.
 *
 * The input is the same raw trait map the bytecode compiler takes.
 * Conditions and results become expression trees when the ruleset first
 * needs them. Literal-only maps, lists, and templates fold into a single
 * literal node.
 *
 * @phpstan-import-type Condition from ExprRuleset
 * @phpstan-import-type Result from ExprRuleset
 *
 * @internal
 */
final class ExprCompiler
{
    /** @var array<string, int> */
    private array $registerIndex = [];

    /**
     * @var list<array{
     *     name:string,
     *     builtIn:?string,
     *     default:mixed,
     *     required:bool,
     *     type:string
     * }>
     */
    private array $registerDefs = [];

    /**
     * @param array<string, RulesFunctionInterface> $functions
     */
    public function __construct(private readonly array $functions) {}

    /**
     * Build a ruleset whose conditions and results compile on first use.
     *
     * Registers are allocated up front, so a lazily compiled expression
     * can reference any parameter or assigned variable.
     *
     * shortcut: a reference to a variable assigned by a later condition is
     * not rejected, upgrade when rulesets need that check.
     *
     * @param array<string, mixed> $trait Raw `endpointBdd` trait value.
     */
    public function compile(array $trait): ExprRuleset
    {
        $this->registerIndex = [];
        $this->registerDefs = [];

        $inputs = [];
        foreach ($trait['parameters'] ?? [] as $name => $def) {
            $inputs[$name] = $this->allocRegister($name, [
                'name' => $name,
                'builtIn' => $def['builtIn'] ?? null,
                'default' => $def['default'] ?? null,
                'required' => (bool) ($def['required'] ?? false),
                'type' => \strtolower((string) ($def['type'] ?? 'string'))
            ]);
        }
        $conditions = $trait['conditions'] ?? [];
        foreach ($conditions as $cond) {
            $assign = $cond['assign'] ?? null;
            if ($assign !== null) {
                $this->allocRegister($assign, [
                    'name' => $assign,
                    'builtIn' => null,
                    'default' => null,
                    'required' => false,
                    'type' => 'any'
                ]);
            }
        }

        return new ExprRuleset(
            registers: $this->registerDefs,
            inputs: $inputs,
            rawConditions: $conditions,
            rawResults: $trait['results'] ?? [],
            nodeBlob: (string) ($trait['nodes'] ?? ''),
            nodeCount: (int) ($trait['nodeCount'] ?? 0),
            root: (int) ($trait['root'] ?? 0),
            compiler: clone $this
        );
    }

    /**
     * @param array{
     *     name:string,
     *     builtIn:?string,
     *     default:mixed,
     *     required:bool,
     *     type:string
     * } $def
     */
    private function allocRegister(string $name, array $def): int
    {
        if (isset($this->registerIndex[$name])) {
            return $this->registerIndex[$name];
        }
        $idx = \count($this->registerDefs);
        $this->registerDefs[] = $def;
        $this->registerIndex[$name] = $idx;

        return $idx;
    }

    /**
     * @param array<string, mixed> $cond
     *
     * @return Condition
     */
    public function compileCondition(array $cond): array
    {
        $assign = $cond['assign'] ?? null;

        return [
            'expr' => $this->compileCall([
                'fn' => (string) ($cond['fn'] ?? ''),
                'argv' => $cond['argv'] ?? []
            ]),
            'assign' => $assign === null ? null : $this->registerIndex[$assign]
        ];
    }

    /**
     * @param array<string, mixed> $result
     *
     * @return Result
     */
    public function compileResult(array $result): array
    {
        if (($result['type'] ?? 'endpoint') === 'error') {
            return [
                'isError' => true,
                'value' => $this->compileTemplate($result['error'] ?? ''),
                'headers' => null,
                'properties' => null
            ];
        }

        $endpoint = $result['endpoint'] ?? [];
        $headers = $endpoint['headers'] ?? [];
        $properties = $endpoint['properties'] ?? [];

        $headerEntries = [];
        foreach ($headers as $name => $values) {
            $items = [];
            foreach ((array) $values as $value) {
                $items[] = $this->compileTemplate($value);
            }
            $headerEntries[$name] = self::fold(Expr::listOf($items));
        }

        return [
            'isError' => false,
            'value' => $this->compileTemplate($endpoint['url'] ?? ''),
            'headers' => empty($headers)
                ? null
                : self::fold(Expr::mapOf($headerEntries)),
            'properties' => empty($properties)
                ? null
                : $this->compileLiteral($properties)
        ];
    }

    private function compileLiteral(mixed $value): Expr
    {
        if (\is_array($value)) {
            if (\array_is_list($value)) {
                $items = [];
                foreach ($value as $item) {
                    $items[] = $this->compileLiteral($item);
                }

                return self::fold(Expr::listOf($items));
            }
            $entries = [];
            foreach ($value as $key => $item) {
                $entries[$key] = $this->compileLiteral($item);
            }

            return self::fold(Expr::mapOf($entries));
        }

        return \is_string($value)
            ? $this->compileTemplate($value)
            : Expr::lit($value);
    }

    /**
     * Compile a literal, reference, function call, or string template.
     */
    private function compileTemplate(mixed $expr): Expr
    {
        if (\is_array($expr) && isset($expr['ref'])) {
            return $this->reg((string) $expr['ref'], 'parameter');
        }
        if (\is_array($expr) && isset($expr['fn'])) {
            return $this->compileCall($expr);
        }
        if (!\is_string($expr)) {
            return Expr::lit($expr);
        }

        $parts = [];
        foreach (self::splitTemplate($expr) as [$kind, $text]) {
            $parts[] = $kind === 'lit'
                ? Expr::lit($text)
                : $this->templateRef($text);
        }

        return \count($parts) === 1
            ? $parts[0]
            : self::fold(Expr::concat($parts));
    }

    private function templateRef(string $path): Expr
    {
        $hash = \strpos($path, '#');
        if ($hash === false) {
            return $this->reg($path, 'template');
        }

        return Expr::access(
            $this->reg(\substr($path, 0, $hash), 'template'),
            \explode('#', \substr($path, $hash + 1))
        );
    }

    private function reg(string $name, string $what): Expr
    {
        $index = $this->registerIndex[$name] ?? null;
        if ($index === null) {
            throw new \RuntimeException(
                $what === 'parameter'
                    ? "Unknown parameter reference: {$name}"
                    : "Unknown template reference: {$name}"
            );
        }

        return Expr::reg($index);
    }

    /**
     * @param array<string, mixed> $expr
     */
    private function compileCall(array $expr): Expr
    {
        $fn = (string) ($expr['fn'] ?? '');
        $argv = $expr['argv'] ?? [];

        if ($fn === 'getAttr'
            && isset($argv[0], $argv[1])
            && \is_string($argv[1])
        ) {
            return Expr::access(
                $this->compileTemplate($argv[0]),
                self::parsePropertyPath($argv[1])
            );
        }

        $args = [];
        foreach ($argv as $arg) {
            $args[] = $this->compileTemplate($arg);
        }
        $function = $this->functions[$fn] ?? throw new \RuntimeException(
            "Unknown endpoint rules function: {$fn}"
        );
        $arity = \count($args);
        $expected = $function->getArgumentCount();
        if ($fn === 'coalesce' && $arity < 2) {
            throw new \RuntimeException(
                "Endpoint rules function {$fn} expects at least 2 "
                    . "arguments, got {$arity}"
            );
        }
        if ($expected !== -1 && $arity !== $expected) {
            throw new \RuntimeException(
                "Endpoint rules function {$fn} expects {$expected} "
                    . "arguments, got {$arity}"
            );
        }

        return Expr::call($fn, $args);
    }

    /**
     * Replace a node whose children are all literals with one literal.
     */
    private static function fold(Expr $expr): Expr
    {
        if ($expr->type !== ExprType::Concat
            && $expr->type !== ExprType::ListOf
            && $expr->type !== ExprType::MapOf
        ) {
            return $expr;
        }

        $out = $expr->type === ExprType::Concat ? '' : [];
        foreach ($expr->children as $key => $child) {
            if (!$child->isLit()) {
                return $expr;
            }
            if (\is_string($out)) {
                $out .= $child->value;
            } else {
                $out[$key] = $child->value;
            }
        }

        return Expr::lit($out);
    }

    /**
     * Split a Smithy string template into literal and reference segments.
     *
     * Double braces (`{{` and `}}`) escape literal braces.
     *
     * @return list<array{0:string,1:string}>
     */
    private static function splitTemplate(string $s): array
    {
        $segments = [];
        $i = 0;
        $n = \strlen($s);
        $lit = '';
        while ($i < $n) {
            $ch = $s[$i];
            if ($ch === '{' && $i + 1 < $n && $s[$i + 1] === '{') {
                $lit .= '{';
                $i += 2;
            } elseif ($ch === '}' && $i + 1 < $n && $s[$i + 1] === '}') {
                $lit .= '}';
                $i += 2;
            } elseif ($ch === '{') {
                if ($lit !== '') {
                    $segments[] = ['lit', $lit];
                    $lit = '';
                }
                $close = \strpos($s, '}', $i + 1);
                if ($close === false) {
                    throw new \RuntimeException(
                        "Unterminated template ref in: {$s}"
                    );
                }
                $segments[] = ['ref', \substr($s, $i + 1, $close - $i - 1)];
                $i = $close + 1;
            } else {
                $lit .= $ch;
                $i++;
            }
        }
        if ($lit !== '') {
            $segments[] = ['lit', $lit];
        }

        return $segments === [] ? [['lit', '']] : $segments;
    }

    /**
     * Parse a `getAttr` path such as `foo.bar[3].baz` into steps.
     *
     * @return list<string|int>
     */
    private static function parsePropertyPath(string $path): array
    {
        if ($path === '' || $path[0] === '.' || \str_ends_with($path, '.')) {
            throw new \RuntimeException("Malformed property path: {$path}");
        }

        $out = [];
        $token = '';
        $i = 0;
        $n = \strlen($path);
        while ($i < $n) {
            $ch = $path[$i];
            if ($ch === '.') {
                $next = $i + 1 < $n ? $path[$i + 1] : '';
                if ($token === '') {
                    $previous = $i > 0 ? $path[$i - 1] : '';
                    if ($previous !== ']' || $next === '[') {
                        throw new \RuntimeException(
                            "Malformed property path: {$path}"
                        );
                    }
                    $i++;
                    continue;
                }
                if ($next === '[') {
                    throw new \RuntimeException(
                        "Malformed property path: {$path}"
                    );
                }
                $out[] = $token;
                $token = '';
                $i++;
            } elseif ($ch === '[') {
                if ($token !== '') {
                    $out[] = $token;
                    $token = '';
                }
                $close = \strpos($path, ']', $i);
                if ($close === false) {
                    throw new \RuntimeException(
                        "Malformed index in path: {$path}"
                    );
                }
                $index = \substr($path, $i + 1, $close - $i - 1);
                if ($index === '' || !\preg_match('/^-?\d+$/', $index)) {
                    throw new \RuntimeException(
                        "Malformed index in path: {$path}"
                    );
                }
                $out[] = (int) $index;
                $i = $close + 1;
            } else {
                $token .= $ch;
                $i++;
            }
        }
        if ($token !== '') {
            $out[] = $token;
        }

        return $out;
    }
}
