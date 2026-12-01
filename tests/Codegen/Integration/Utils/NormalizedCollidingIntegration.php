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

final class NormalizedCollidingIntegration extends AbstractCodegenIntegration
{
    public function generateAdditionalFiles(CodegenContext $context): iterable
    {
        yield new GeneratedFile(
            $context->settings->outputDir
                . DIRECTORY_SEPARATOR
                . '.'
                . DIRECTORY_SEPARATOR
                . 'Human.php',
            "<?php\n"
        );
    }
}
