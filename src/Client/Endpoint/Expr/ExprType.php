<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

/**
 * The kinds of node in an {@see Expr} tree.
 *
 * @internal
 */
enum ExprType
{
    /** A constant value. */
    case Lit;

    /** A read of an endpoint parameter or assigned variable. */
    case Reg;

    /** A string template: parts are concatenated and null becomes ''. */
    case Concat;

    /** A property or index path read from an array value. */
    case Access;

    /** A call to a rules function by name. */
    case Call;

    /** A list whose items are expressions. */
    case ListOf;

    /** A map whose values are expressions. */
    case MapOf;
}
