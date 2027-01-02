<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Endpoint\Support;

use Smithy\Client\Endpoint\Bytecode\EndpointResolutionTraceInterface;
use Smithy\Core\Endpoint\Endpoint;

/**
 * A trace that discards everything, so a traced run measures only the
 * cost of the per-node callbacks.
 */
final class NoopTrace implements EndpointResolutionTraceInterface
{
    public function parameters(array $parameters): void {}

    public function node(
        int $nodeReference,
        int $conditionIndex,
        bool $satisfied,
        bool $branch
    ): void {}

    public function result(int $resultIndex, ?Endpoint $endpoint): void {}
}
