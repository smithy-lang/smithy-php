<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Endpoint\Support;

use Smithy\Client\Endpoint\Bytecode\Bytecode;
use Smithy\Client\Endpoint\Bytecode\Compiler\BddCompiler;
use Smithy\Client\Endpoint\Bytecode\Compiler\BytecodeSourceGenerator;
use Smithy\Client\Endpoint\Bytecode\Evaluator;
use Smithy\Client\Endpoint\Bytecode\RulesFunctionInterface;
use Smithy\Client\Endpoint\Bytecode\StdFunctions;
use Smithy\Client\Endpoint\Expr\EmittedResolverInterface;
use Smithy\Client\Endpoint\Expr\ExprCompiler;
use Smithy\Client\Endpoint\Expr\ExprLowering;
use Smithy\Client\Endpoint\Expr\SourceEmitter;
use Smithy\Core\Endpoint\Endpoint;
use Smithy\Tests\Client\Endpoint\Expr\Utils\AwsFunctions;

/**
 * Builds resolvers for one endpointBdd trait on each engine.
 *
 * - `bytecode`: `BddCompiler` and the bytecode `Evaluator`, built from the
 *   trait. This is the dynamic client path today.
 * - `expr`: `ExprCompiler` and lazy `ExprLowering`, built from the trait.
 * - `generated-bytecode`: the class `BytecodeSourceGenerator` writes,
 *   run by the same `Evaluator`. This is the generated client path today.
 * - `generated-source`: the class `SourceEmitter` writes.
 *
 * The generated classes are written under `build/benchmarks/endpoint/` and
 * loaded once per engines object. The `aws.*` rules functions come from the
 * test helper registry, because smithy-php ships none.
 */
final class Engines
{
    public const ALL = [
        'bytecode',
        'expr',
        'generated-bytecode',
        'generated-source'
    ];

    private static int $counter = 0;

    /** @var array<string, RulesFunctionInterface> */
    private readonly array $functions;

    /** Generated `Bytecode` holder class, and the file that defines it. */
    public readonly string $bytecodeClass;

    public readonly string $bytecodeFile;

    /** Emitted resolver class, and the file that defines it. */
    public readonly string $sourceClass;

    public readonly string $sourceFile;

    /** @var array{bytecode: int, source: int} Generated file sizes in bytes. */
    public readonly array $generatedSizes;

    /**
     * @param array<string, mixed> $trait Raw `endpointBdd` trait value.
     */
    public function __construct(
        private readonly array $trait,
        string $root
    ) {
        $this->functions = self::registry();

        $id = ++self::$counter;
        $namespace = 'Smithy\\Benchmarks\\Endpoint\\Generated';
        $directory = $root . '/build/benchmarks/endpoint';
        if (!\is_dir($directory) && !\mkdir($directory, 0777, true)) {
            throw new \RuntimeException(
                "Unable to create benchmark directory: {$directory}"
            );
        }

        $bytecodeName = "Case{$id}EndpointBytecode";
        $sourceName = "Case{$id}EndpointSource";
        \file_put_contents(
            "{$directory}/{$bytecodeName}.php",
            (new BytecodeSourceGenerator())->generate(
                (new BddCompiler($this->functions))->compile($trait),
                $namespace,
                $bytecodeName
            )
        );
        \file_put_contents(
            "{$directory}/{$sourceName}.php",
            (new SourceEmitter($this->functions))->emit(
                (new ExprCompiler($this->functions))->compile($trait),
                $namespace,
                $sourceName
            )
        );
        // Opcache does not store a file changed in the last
        // `opcache.file_update_protection` seconds (2 by default), and PHP then
        // runs it without opcache's optimizer. Date the files back so the
        // generated classes run as cached code, like shipped ones.
        foreach ([$bytecodeName, $sourceName] as $name) {
            \touch("{$directory}/{$name}.php", \time() - 3600);
        }
        $this->generatedSizes = [
            'bytecode' => (int) \filesize("{$directory}/{$bytecodeName}.php"),
            'source' => (int) \filesize("{$directory}/{$sourceName}.php")
        ];
        require_once "{$directory}/{$bytecodeName}.php";
        require_once "{$directory}/{$sourceName}.php";
        $this->bytecodeClass = "{$namespace}\\{$bytecodeName}";
        $this->bytecodeFile = "{$directory}/{$bytecodeName}.php";
        $this->sourceClass = "{$namespace}\\{$sourceName}";
        $this->sourceFile = "{$directory}/{$sourceName}.php";
    }

    /**
     * Return the rules functions: the standard library and the `aws.*`
     * functions from the test registry.
     *
     * @return array<string, RulesFunctionInterface>
     */
    public static function registry(): array
    {
        return StdFunctions::all() + AwsFunctions::all();
    }

    /**
     * Return a closure that creates a fresh resolver on the engine.
     *
     * The resolver is a closure from endpoint parameters to an endpoint.
     *
     * @return \Closure(): \Closure(array<string, mixed>): Endpoint
     */
    public function factory(string $engine): \Closure
    {
        $trait = $this->trait;

        return match ($engine) {
            'bytecode', 'expr' => fn(): \Closure => self::createDynamic(
                $engine,
                $trait
            ),
            'generated-bytecode' => fn(): \Closure => (new Evaluator(
                $this->bytecodeClass::get()
            ))->evaluate(...),
            'generated-source' => fn(): \Closure => $this->newSource()
                ->resolve(...),
            default => throw new \InvalidArgumentException(
                "Unknown engine: {$engine}"
            )
        };
    }

    /**
     * Build a dynamic-engine resolver from a trait.
     *
     * @param array<string, mixed> $trait Raw `endpointBdd` trait value.
     *
     * @return \Closure(array<string, mixed>): Endpoint
     */
    public static function createDynamic(string $engine, array $trait): \Closure
    {
        $functions = self::registry();
        if ($engine === 'bytecode') {
            return (new Evaluator(
                (new BddCompiler($functions))->compile($trait)
            ))->evaluate(...);
        }
        if ($engine === 'expr') {
            return (new ExprLowering(
                (new ExprCompiler($functions))->compile($trait),
                $functions
            ))->evaluate(...);
        }

        throw new \InvalidArgumentException(
            "Engine {$engine} does not build from a trait."
        );
    }

    /**
     * Return a closure that loads the shipped form of a generated engine.
     *
     * For `generated-bytecode` this builds a `Bytecode` from the arrays the
     * generated class holds. For `generated-source` it instantiates the
     * emitted class. PHP has no serialized bytecode format, so these arrays
     * are the form a generated client ships.
     *
     * @return \Closure(): object
     */
    public function loader(string $engine): \Closure
    {
        if ($engine === 'generated-source') {
            return fn(): object => $this->newSource();
        }
        if ($engine !== 'generated-bytecode') {
            throw new \InvalidArgumentException(
                "Engine {$engine} has no generated form."
            );
        }

        $b = $this->bytecodeClass::get();

        return static fn(): object => new Bytecode(
            $b->code,
            $b->constants,
            $b->functions,
            $b->registers,
            $b->inputRegisterMap,
            $b->bddNodes,
            $b->bddRoot,
            $b->conditionOffsets,
            $b->resultOffsets,
            $b->conditionTypes,
            $b->conditionOperands
        );
    }

    /**
     * @return array<string, RulesFunctionInterface>
     */
    public function functions(): array
    {
        return $this->functions;
    }

    private function newSource(): EmittedResolverInterface
    {
        $source = new ($this->sourceClass)();
        if (!$source instanceof EmittedResolverInterface) {
            throw new \LogicException('Emitted class is not a resolver.');
        }

        return $source;
    }
}
