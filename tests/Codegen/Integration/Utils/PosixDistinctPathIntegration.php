<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Integration\Utils;

use Smithy\Codegen\CodegenContext;
use Smithy\Codegen\Generator\GeneratedFile;
use Smithy\Codegen\Integration\AbstractCodegenIntegration;

final class PosixDistinctPathIntegration extends AbstractCodegenIntegration
{
    public function generateAdditionalFiles(CodegenContext $context): iterable
    {
        yield new GeneratedFile(
            $context->settings->outputDir
                . DIRECTORY_SEPARATOR
                . 'meta\\index.php',
            "<?php\n"
        );
        yield new GeneratedFile(
            $context->settings->outputDir
                . DIRECTORY_SEPARATOR
                . 'meta'
                . DIRECTORY_SEPARATOR
                . 'index.php',
            "<?php\n"
        );
    }
}
