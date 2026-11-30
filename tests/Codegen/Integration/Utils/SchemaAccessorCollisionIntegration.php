<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Integration\Utils;

use Smithy\Codegen\CodegenSettings;
use Smithy\Codegen\Integration\AbstractCodegenIntegration;
use Smithy\Codegen\Model\SmithyModel;
use Smithy\Codegen\PhpSymbolProviderInterface;

final class SchemaAccessorCollisionIntegration extends
    AbstractCodegenIntegration
{
    public function decorateSymbolProvider(
        PhpSymbolProviderInterface $symbolProvider,
        SmithyModel $model,
        CodegenSettings $settings
    ): PhpSymbolProviderInterface
    {
        return new SchemaAccessorCollisionSymbolProvider($symbolProvider);
    }
}
