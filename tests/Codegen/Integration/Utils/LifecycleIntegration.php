<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Integration\Utils;

use Smithy\Codegen\CodegenContext;
use Smithy\Codegen\CodegenSettings;
use Smithy\Codegen\Generator\GeneratedFile;
use Smithy\Codegen\Integration\AbstractCodegenIntegration;
use Smithy\Codegen\Model\SmithyModel;
use Smithy\Codegen\PhpSymbolProviderInterface;

final class LifecycleIntegration extends AbstractCodegenIntegration
{
    public function preprocessModel(
        SmithyModel $model,
        CodegenSettings $settings
    ): SmithyModel
    {
        $data = $model->toArray();
        $data['shapes']['smithy.example#Human']['traits'][
            'smithy.api#documentation'
        ] = 'Integration documentation';

        return SmithyModel::fromArray($data);
    }

    public function customizeSettings(
        CodegenSettings $settings,
        SmithyModel $model
    ): CodegenSettings
    {
        return $settings->copyWith([
            'namespace' => 'Smithy\\Integrated'
        ]);
    }

    public function decorateSymbolProvider(
        PhpSymbolProviderInterface $symbolProvider,
        SmithyModel $model,
        CodegenSettings $settings
    ): PhpSymbolProviderInterface
    {
        return new PropertyNameSymbolProvider($symbolProvider);
    }

    public function generateAdditionalFiles(CodegenContext $context): iterable
    {
        yield new GeneratedFile(
            $context->settings->outputDir
                . DIRECTORY_SEPARATOR
                . 'IntegrationMetadata.php',
            "<?php\n// built-in files: "
                . \count($context->generatedFiles)
                . "\n"
        );
    }
}
