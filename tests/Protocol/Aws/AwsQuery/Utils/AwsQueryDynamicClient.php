<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws\AwsQuery\Utils;

use Smithy\Client\Dynamic\{
    DynamicClient,
    DynamicClientRuntime
};

/**
 * Register AWS Query's custom error discriminator for the generic client.
 */
final class AwsQueryDynamicClient extends DynamicClient
{
    protected static function getDefaultRuntime(): DynamicClientRuntime
    {
        return parent::getDefaultRuntime()->merge(
            new DynamicClientRuntime(
                errorDiscriminatorTraits: [
                    'aws.protocols#awsQueryError' => 'code'
                ]
            )
        );
    }
}
