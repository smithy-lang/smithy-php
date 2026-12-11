<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Endpoint\Expr\Utils;

/**
 * Build a one-condition `endpointBdd` trait that tests
 * `stringEquals(Other, <literal>)`.
 *
 * The match result returns `https://match.example` and the other branch
 * returns `https://other.example`.
 */
final class StringEqualsTraitFixture
{
    private const RESULT_OFFSET = 100_000_000;

    private function __construct() {}

    /**
     * @return array<string, mixed>
     */
    public static function build(string $literal): array
    {
        $bytes = '';
        foreach ([[-1, 1, -1], [0, self::RESULT_OFFSET + 1, self::RESULT_OFFSET + 2]] as $triple) {
            foreach ($triple as $value) {
                $bytes .= \pack('N', $value & 0xFFFFFFFF);
            }
        }

        return [
            'parameters' => [
                'Region' => ['type' => 'String'],
                'Other' => ['type' => 'String']
            ],
            'conditions' => [
                [
                    'fn' => 'stringEquals',
                    'argv' => [['ref' => 'Other'], $literal]
                ]
            ],
            'results' => [
                [
                    'type' => 'endpoint',
                    'endpoint' => ['url' => 'https://match.example']
                ],
                [
                    'type' => 'endpoint',
                    'endpoint' => ['url' => 'https://other.example']
                ]
            ],
            'nodes' => \base64_encode($bytes),
            'nodeCount' => 2,
            'root' => 2
        ];
    }
}
