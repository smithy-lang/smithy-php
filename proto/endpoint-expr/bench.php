<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

/*
 * One benchmark measurement per process. Prints one JSON line.
 *
 *   php bench.php <mode> <engine> <service> <dir> [iterations]
 *
 * mode:    dyn-cold | gen-cold | warm | mem
 * engine:  bytecode | closures | source
 * service: s3 | sts
 * dir:     directory that holds the generated files from generate.php
 */

use Smithy\Client\Endpoint\Bytecode\Compiler\BddCompiler;
use Smithy\Client\Endpoint\Bytecode\Evaluator;
use Smithy\Client\Endpoint\Expr\ExprCompiler;
use Smithy\Client\Endpoint\Expr\ExprLowering;
use Smithy\Tests\Client\Endpoint\Expr\Utils\ResolverSet;

require __DIR__ . '/../../vendor/autoload.php';

[, $mode, $engine, $service, $dir] = $argv;
$iterations = (int) ($argv[5] ?? 100000);
$models = $_SERVER['AWS_MODELS_DIR']
    ?? '/Users/obrins/Development/smithy-php/aws-models';
$paths = ['s3' => 's3/2006-03-01', 'sts' => 'sts/2011-06-15'];
$trait = json_decode(
    (string) file_get_contents("{$models}/{$paths[$service]}/endpoint-bdd-1.json"),
    true
);
$functions = ResolverSet::functions();
$first = [
    's3' => ['Region' => 'us-east-1', 'Bucket' => 'my-bucket',
        'UseFIPS' => false, 'UseDualStack' => false, 'Accelerate' => false],
    'sts' => ['Region' => 'us-east-1', 'UseFIPS' => false,
        'UseDualStack' => false]
][$service];

$mixes = [
    's3' => [
        $first,
        ['Region' => 'us-east-1', 'Bucket' => 'my-bucket', 'UseFIPS' => false,
            'UseDualStack' => false, 'ForcePathStyle' => true],
        ['Region' => 'us-west-2', 'Bucket' => 'my-bucket', 'UseFIPS' => true,
            'UseDualStack' => false],
        ['Region' => 'eu-west-1', 'Bucket' => 'my-bucket', 'UseFIPS' => true,
            'UseDualStack' => true],
        ['Region' => 'us-west-2', 'UseFIPS' => false, 'UseDualStack' => false,
            'Bucket' => 'arn:aws:s3:us-west-2:123456789012:accesspoint:myendpoint'],
        ['Region' => 'us-east-1', 'UseFIPS' => false, 'UseDualStack' => false,
            'Bucket' => 'my-bucket', 'Endpoint' => 'https://s3.example.com'],
        ['Region' => 'us-east-1', 'UseFIPS' => false, 'UseDualStack' => false,
            'Bucket' => 'my.dotted.bucket'],
        ['Region' => 'ap-south-1', 'UseFIPS' => false, 'UseDualStack' => false]
    ],
    'sts' => [
        $first,
        ['Region' => 'eu-west-1', 'UseFIPS' => false, 'UseDualStack' => false],
        ['Region' => 'us-east-1', 'UseFIPS' => false, 'UseDualStack' => false,
            'UseGlobalEndpoint' => true],
        ['Region' => 'us-west-2', 'UseFIPS' => true, 'UseDualStack' => false],
        ['Region' => 'us-west-2', 'UseFIPS' => true, 'UseDualStack' => true],
        ['Region' => 'cn-north-1', 'UseFIPS' => false, 'UseDualStack' => false],
        ['Region' => 'ap-south-1', 'UseFIPS' => false, 'UseDualStack' => false,
            'Endpoint' => 'https://sts.example.com']
    ]
][$service];

$class = ['bytecode' => 'Bytecode', 'source' => 'Source'];
$build = static function () use (
    $engine,
    $mode,
    $trait,
    $functions,
    $dir,
    $service
): Closure {
    if ($engine === 'bytecode' && $mode === 'dyn-cold') {
        $bytecode = (new BddCompiler($functions))->compile($trait);

        return (new Evaluator($bytecode))->evaluate(...);
    }
    if ($engine === 'closures' || $engine === 'eager') {
        $ruleset = (new ExprCompiler($functions))->compile($trait);

        return (new ExprLowering($functions))
            ->lower($ruleset, $engine === 'eager')
            ->evaluate(...);
    }
    if ($engine === 'bytecode') {
        require "{$dir}/{$service}-bytecode.php";
        $bytecode = \Bench\Generated\EndpointBytecode::get();

        return (new Evaluator($bytecode))->evaluate(...);
    }
    require "{$dir}/{$service}-{$engine}.php";
    $resolver = new \Bench\Generated\Source();

    return $resolver->resolve(...);
};

if ($mode === 'dyn-cold') {
    // Load every class involved before the clock starts.
    foreach ([BddCompiler::class, Evaluator::class, ExprCompiler::class,
        ExprLowering::class, \Smithy\Client\Endpoint\Expr\ClosureEvaluator::class,
        \Smithy\Client\Endpoint\Expr\ExprRuntime::class,
        \Smithy\Client\Endpoint\Bytecode\Bytecode::class] as $c) {
        class_exists($c);
    }
    foreach (['Lit', 'Reg', 'Concat', 'Access', 'Call', 'MapOf', 'ListOf',
        'ExprCondition', 'ExprResult', 'ExprRuleset'] as $c) {
        class_exists("Smithy\\Client\\Endpoint\\Expr\\{$c}");
    }
    class_exists(\Smithy\Core\Endpoint\Endpoint::class);
    class_exists(\Smithy\Core\Endpoint\EndpointAuthScheme::class);
    $t0 = hrtime(true);
    $resolve = $build();
    $tBuild = hrtime(true) - $t0;
    $resolve($first);
    $ns = hrtime(true) - $t0;
    echo json_encode([
        'ns' => $ns,
        'ns_build' => $tBuild,
        'peak' => memory_get_peak_usage()
    ]), "\n";
    exit(0);
}

if ($mode === 'gen-cold') {
    foreach ([Evaluator::class, \Smithy\Client\Endpoint\Bytecode\Bytecode::class,
        \Smithy\Client\Endpoint\Expr\ExprRuntime::class] as $c) {
        class_exists($c);
    }
    $before = memory_get_usage();
    $opBefore = function_exists('opcache_get_status')
        && ($status = opcache_get_status(false)) !== false
        ? $status['memory_usage']['used_memory']
        : null;
    $t0 = hrtime(true);
    $resolve = $build();
    $resolve($first);
    $ns = hrtime(true) - $t0;
    $out = ['ns' => $ns, 'peak' => memory_get_peak_usage(),
        'php_mem' => memory_get_usage() - $before];
    if (function_exists('opcache_get_status')
        && ($status = opcache_get_status(false)) !== false
    ) {
        $out['opcache_delta'] = $status['memory_usage']['used_memory']
            - (int) $opBefore;
    }
    echo json_encode($out), "\n";
    exit(0);
}

// warm
foreach ([Evaluator::class, \Smithy\Client\Endpoint\Bytecode\Bytecode::class,
    \Smithy\Client\Endpoint\Expr\ExprRuntime::class] as $c) {
    class_exists($c);
}
$resolve = $build();
$n = count($mixes);
for ($i = 0; $i < 5000; $i++) {
    $resolve($mixes[$i % $n]);
}
$t0 = hrtime(true);
for ($i = 0; $i < $iterations; $i++) {
    $resolve($mixes[$i % $n]);
}
$ns = hrtime(true) - $t0;
echo json_encode([
    'ns' => $ns,
    'ns_per_call' => $ns / $iterations,
    'peak' => memory_get_peak_usage()
]), "\n";
