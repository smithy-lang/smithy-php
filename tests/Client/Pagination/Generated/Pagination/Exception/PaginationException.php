<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Pagination\Generated\Pagination\Exception;

use Smithy\Core\Exception\ApiException;

/**
 * Base exception for all Pagination service errors.
 *
 * Catch this to handle any error from the Pagination service,
 * whether modeled or unmodeled.
 */
class PaginationException extends ApiException {}
