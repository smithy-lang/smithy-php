<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Waiter\Generated\Waiter\Exception;

use Smithy\Core\Exception\ApiException;

/**
 * Base exception for all Waiter service errors.
 *
 * Catch this to handle any error from the Waiter service,
 * whether modeled or unmodeled.
 */
class WaiterException extends ApiException {}
