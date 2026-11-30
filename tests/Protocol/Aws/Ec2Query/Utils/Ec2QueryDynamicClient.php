<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Protocol\Aws\Ec2Query\Utils;

use Smithy\Client\Dynamic\{
    DynamicClient,
    DynamicClientRuntime
};
use Smithy\Core\Serde\{
    Schema,
    SchemaTraitRegistry
};

/**
 * Register the EC2 Query name trait for the generic client.
 */
final class Ec2QueryDynamicClient extends DynamicClient
{
    protected static function getDefaultRuntime(): DynamicClientRuntime
    {
        $traitRegistry = new SchemaTraitRegistry();
        $traitRegistry->register(
            'aws.protocols#ec2QueryName',
            Schema::T_EC2_QUERY_NAME
        );

        return parent::getDefaultRuntime()->merge(
            new DynamicClientRuntime(
                traitRegistry: $traitRegistry
            )
        );
    }
}
