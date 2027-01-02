<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

use Smithy\Core\Endpoint\Endpoint;

/**
 * Contract of a resolver class produced by {@see SourceEmitter}.
 *
 * @internal
 */
interface EmittedResolverInterface
{
    /**
     * @param array<string, mixed> $params Named endpoint parameter values.
     */
    public function resolve(array $params): Endpoint;
}
