<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Endpoint\Expr\Utils;

use Smithy\Client\Endpoint\Bytecode\Compiler\BddCompiler;
use Smithy\Client\Endpoint\Bytecode\Evaluator;
use Smithy\Client\Endpoint\Bytecode\RulesFunctionInterface;
use Smithy\Client\Endpoint\Bytecode\StdFunctions;
use Smithy\Client\Endpoint\Expr\EmittedResolverInterface;
use Smithy\Client\Endpoint\Expr\ExprCompiler;
use Smithy\Client\Endpoint\Expr\ExprLowering;
use Smithy\Client\Endpoint\Expr\ExprRuleset;
use Smithy\Client\Endpoint\Expr\SourceEmitter;
use Smithy\Core\Endpoint\Endpoint;

/**
 * Build the bytecode, closure, and emitted-source resolvers for one trait.
 */
final class ResolverSet
{
    private static int $counter = 0;

    private function __construct() {}

    /**
     * @return array<string, RulesFunctionInterface>
     */
    public static function functions(): array
    {
        return StdFunctions::all() + AwsFunctions::all();
    }

    /**
     * @param array<string, mixed> $trait
     *
     * @return array<string, \Closure(array<string, mixed>): Endpoint>
     */
    public static function build(array $trait): array
    {
        $functions = self::functions();
        $evaluator = new Evaluator(
            (new BddCompiler($functions))->compile($trait)
        );

        $ruleset = (new ExprCompiler($functions))->compile($trait);
        $closures = new ExprLowering($ruleset, $functions);
        $eager = new ExprLowering($ruleset, $functions, eager: true);

        return [
            'bytecode' => $evaluator->evaluate(...),
            'closures' => $closures->evaluate(...),
            'eager' => $eager->evaluate(...),
            'source' => self::emit($functions, $ruleset)->resolve(...)
        ];
    }

    /**
     * @param array<string, RulesFunctionInterface> $functions
     */
    private static function emit(
        array $functions,
        ExprRuleset $ruleset
    ): EmittedResolverInterface
    {
        $class = 'EmittedResolver' . ++self::$counter;
        $source = (new SourceEmitter($functions))->emit(
            $ruleset,
            'Smithy\Tests\Generated',
            $class
        );
        $file = \sys_get_temp_dir() . "/{$class}-" . \getmypid() . '.php';
        \file_put_contents($file, $source);
        require $file;
        \unlink($file);
        $fqcn = "Smithy\\Tests\\Generated\\{$class}";
        $emitted = new $fqcn();
        if (!$emitted instanceof EmittedResolverInterface) {
            throw new \LogicException('Emitted class is not a resolver');
        }

        return $emitted;
    }

    /**
     * Run one resolver and describe its endpoint or failure as plain data.
     *
     * @param \Closure(array<string, mixed>): Endpoint $resolver
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function outcome(\Closure $resolver, array $params): array
    {
        try {
            $endpoint = $resolver($params);
        } catch (\Throwable $e) {
            return ['error' => [$e::class, $e->getMessage()]];
        }

        $schemes = [];
        foreach ($endpoint->authSchemes as $scheme) {
            $schemes[] = [$scheme->schemeId, $scheme->properties];
        }

        return [
            'url' => $endpoint->url,
            'authSchemes' => $schemes,
            'headers' => $endpoint->headers,
            'properties' => $endpoint->properties
        ];
    }
}
