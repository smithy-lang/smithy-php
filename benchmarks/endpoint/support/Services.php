<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Benchmarks\Endpoint\Support;

/**
 * The services smithy-php's own endpoint benchmarks run, with the endpoint
 * parameters they resolve.
 */
final class Services
{
    /** Service name to its directory in aws-models. */
    public const PATHS = [
        's3' => 's3/2006-03-01',
        'sts' => 'sts/2011-06-15'
    ];

    private function __construct() {}

    /**
     * Return the parameters of one typical request: an S3 virtual-hosted
     * bucket, or an STS regional endpoint.
     *
     * @return array<string, mixed>
     */
    public static function first(string $service): array
    {
        return self::mix($service)[0];
    }

    /**
     * Return a mix of typical requests.
     *
     * S3: virtual-host bucket, path style, FIPS, FIPS with dual-stack, an
     * access point ARN, a custom endpoint, a dotted bucket, and no bucket.
     * STS: regional, another region, the global opt-in, FIPS, FIPS with
     * dual-stack, a China region, and a custom endpoint.
     *
     * @return list<array<string, mixed>>
     */
    public static function mix(string $service): array
    {
        return match ($service) {
            's3' => [
                [
                    'Region' => 'us-east-1',
                    'Bucket' => 'my-bucket',
                    'UseFIPS' => false,
                    'UseDualStack' => false,
                    'Accelerate' => false
                ],
                [
                    'Region' => 'us-east-1',
                    'Bucket' => 'my-bucket',
                    'UseFIPS' => false,
                    'UseDualStack' => false,
                    'ForcePathStyle' => true
                ],
                [
                    'Region' => 'us-west-2',
                    'Bucket' => 'my-bucket',
                    'UseFIPS' => true,
                    'UseDualStack' => false
                ],
                [
                    'Region' => 'eu-west-1',
                    'Bucket' => 'my-bucket',
                    'UseFIPS' => true,
                    'UseDualStack' => true
                ],
                [
                    'Region' => 'us-west-2',
                    'UseFIPS' => false,
                    'UseDualStack' => false,
                    'Bucket' => 'arn:aws:s3:us-west-2:123456789012:'
                        . 'accesspoint:myendpoint'
                ],
                [
                    'Region' => 'us-east-1',
                    'UseFIPS' => false,
                    'UseDualStack' => false,
                    'Bucket' => 'my-bucket',
                    'Endpoint' => 'https://s3.example.com'
                ],
                [
                    'Region' => 'us-east-1',
                    'UseFIPS' => false,
                    'UseDualStack' => false,
                    'Bucket' => 'my.dotted.bucket'
                ],
                [
                    'Region' => 'ap-south-1',
                    'UseFIPS' => false,
                    'UseDualStack' => false
                ]
            ],
            'sts' => [
                [
                    'Region' => 'us-east-1',
                    'UseFIPS' => false,
                    'UseDualStack' => false
                ],
                [
                    'Region' => 'eu-west-1',
                    'UseFIPS' => false,
                    'UseDualStack' => false
                ],
                [
                    'Region' => 'us-east-1',
                    'UseFIPS' => false,
                    'UseDualStack' => false,
                    'UseGlobalEndpoint' => true
                ],
                [
                    'Region' => 'us-west-2',
                    'UseFIPS' => true,
                    'UseDualStack' => false
                ],
                [
                    'Region' => 'us-west-2',
                    'UseFIPS' => true,
                    'UseDualStack' => true
                ],
                [
                    'Region' => 'cn-north-1',
                    'UseFIPS' => false,
                    'UseDualStack' => false
                ],
                [
                    'Region' => 'ap-south-1',
                    'UseFIPS' => false,
                    'UseDualStack' => false,
                    'Endpoint' => 'https://sts.example.com'
                ]
            ],
            default => throw new \InvalidArgumentException(
                "Unknown service: {$service}"
            )
        };
    }
}
