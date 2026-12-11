<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * Marker for a node in an endpoint-rules expression tree.
 *
 * Nodes are plain immutable values. {@see ExprLowering} turns a tree into
 * closures and {@see SourceEmitter} turns it into PHP source.
 *
 * @internal
 */
interface Expr
{
}
