<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

/*
 * Router script for `php -S` (see serve.php). Each request builds one S3
 * resolver the way a request in a shared-opcache PHP process would, runs
 * one resolve, and returns the timings as JSON.
 *
 *   /?engine=bytecode-class|bytecode-dyn|closures|eager|source|split
 *   /?status=1
 */

use Smithy\Client\Endpoint\Bytecode\Compiler\BddCompiler;
use Smithy\Client\Endpoint\Bytecode\Evaluator;
use Smithy\Client\Endpoint\Expr\ExprCompiler;
use Smithy\Client\Endpoint\Expr\ExprLowering;
use Smithy\Tests\Client\Endpoint\Expr\Utils\ResolverSet;

require __DIR__ . '/../../vendor/autoload.php';

header('Content-Type: application/json');

if (isset($_GET['status'])) {
    $status = opcache_get_status(false);
    echo json_encode([
        'opcache_used' => $status['memory_usage']['used_memory'],
        'cached_scripts' => $status['opcache_statistics']['num_cached_scripts'],
        'hits' => $status['opcache_statistics']['hits']
    ]);

    return;
}

$engine = (string) ($_GET['engine'] ?? '');
$dir = (string) getenv('GEN_DIR');
$models = (string) getenv('AWS_MODELS_DIR');
$params = ['Region' => 'us-east-1', 'Bucket' => 'my-bucket',
    'UseFIPS' => false, 'UseDualStack' => false, 'Accelerate' => false];

$decode = 0;
$trait = [];
if (in_array($engine, ['bytecode-dyn', 'closures', 'eager'], true)) {
    $t = hrtime(true);
    $trait = json_decode(
        (string) file_get_contents("{$models}/s3/2006-03-01/endpoint-bdd-1.json"),
        true
    );
    $decode = hrtime(true) - $t;
}

$t0 = hrtime(true);
switch ($engine) {
    case 'bytecode-dyn':
        $functions = ResolverSet::functions();
        $resolve = (new Evaluator(
            (new BddCompiler($functions))->compile($trait)
        ))->evaluate(...);
        break;
    case 'closures':
    case 'eager':
        $functions = ResolverSet::functions();
        $resolve = (new ExprLowering($functions))
            ->lower(
                (new ExprCompiler($functions))->compile($trait),
                $engine === 'eager'
            )
            ->evaluate(...);
        break;
    case 'bytecode-class':
        require_once "{$dir}/s3-bytecode.php";
        $resolve = (new Evaluator(\Bench\Generated\EndpointBytecode::get()))
            ->evaluate(...);
        break;
    case 'source':
    case 'split':
        require_once "{$dir}/s3-{$engine}.php";
        $resolve = (new \Bench\Generated\Source())->resolve(...);
        break;
    default:
        http_response_code(400);
        echo '{}';

        return;
}
$t1 = hrtime(true);
$endpoint = $resolve($params);
$t2 = hrtime(true);

echo json_encode([
    'create_ns' => $t1 - $t0,
    'first_ns' => $t2 - $t1,
    'total_ns' => $t2 - $t0,
    'decode_ns' => $decode,
    'url' => $endpoint->url,
    'peak' => memory_get_peak_usage()
]);
