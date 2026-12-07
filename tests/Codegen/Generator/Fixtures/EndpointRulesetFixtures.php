<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codegen\Generator\Fixtures;

use Smithy\Client\Endpoint\Bytecode\Bytecode;

/**
 * Hand-authored `smithy.rules#endpointBdd` traits with resolution cases.
 *
 * Node refs: ref 1 is the true terminal and ref `n` (n >= 2) is the
 * `n - 1`th triple of the node table, so triple 0 is always the
 * `[-1, 1, -1]` terminal placeholder. Result refs are
 * {@see Bytecode::RESULT_OFFSET} plus the 1-based result index.
 *
 * Each case is `[parameters, expectsEndpoint]`.
 */
final class EndpointRulesetFixtures
{
    private function __construct() {}

    /**
     * @return array<string, array{
     *     array<string, mixed>,
     *     list<array{array<string, mixed>, bool}>
     * }>
     */
    public static function all(): array
    {
        return [
            'plain endpoint with headers and properties' => [
                self::plain(),
                [
                    [[], true],
                    [['Region' => 'ignored'], true]
                ]
            ],
            'error only' => [
                self::errorOnly(),
                [
                    [['Region' => 'us-east-1'], false],
                    [[], false]
                ]
            ],
            'regional hosts' => [
                self::regional(),
                [
                    [['Region' => 'us-east-1'], true],
                    [['Region' => 'us-west-2', 'UseFips' => true], true],
                    [['Region' => 'cn-north-1'], true],
                    [['Region' => 'cn-north-1', 'UseFips' => true], true],
                    [['Region' => 'us'], true],
                    [['Region' => 'bad_region!'], false],
                    [[], false],
                    [['Region' => 'us-east-1', 'Bucket' => 'my bucket/key'],
                        true],
                    [['Region' => 'us-east-1', 'Bucket' => 'ünï'], true],
                    [['Region' => 'us-east-1', 'Bucket' => 'b',
                        'UseFips' => true], true],
                    [['Endpoint' => 'http://custom.example:8080/base/'],
                        true],
                    [['Endpoint' => 'https://custom.example/base',
                        'Region' => 'us-east-1'], true],
                    [['Endpoint' => 'not a url'], false]
                ]
            ],
            'collections and conditionals' => [
                self::collections(),
                [
                    [['Parts' => 'a.b.c'], true],
                    [['Parts' => 'a.b.c', 'Alt' => 'x'], true],
                    [['Parts' => 'a.b.c', 'Alt' => 'x', 'Dual' => true],
                        true],
                    [['Parts' => 'solo', 'Dual' => true], true],
                    [['Parts' => ''], true],
                    [[], false]
                ]
            ]
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function plain(): array
    {
        return self::trait(
            parameters: [
                'Region' => ['type' => 'String', 'default' => 'us-east-1']
            ],
            results: [
                [
                    'type' => 'endpoint',
                    'endpoint' => [
                        'url' => 'https://{Region}.plain.example/{{x}}',
                        'headers' => ['x-test' => ['one', '{Region}']],
                        'properties' => [
                            'authSchemes' => [
                                [
                                    'name' => 'sigv4',
                                    'signingName' => 'plain',
                                    'signingRegion' => '{Region}',
                                    'disableDoubleEncoding' => true
                                ]
                            ],
                            'backend' => 'plain'
                        ]
                    ]
                ]
            ],
            triples: [],
            root: Bytecode::RESULT_OFFSET + 1
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function errorOnly(): array
    {
        return self::trait(
            parameters: ['Region' => ['type' => 'String']],
            results: [
                [
                    'type' => 'error',
                    'error' => 'No endpoint for {Region}'
                ]
            ],
            triples: [],
            root: Bytecode::RESULT_OFFSET + 1
        );
    }

    /**
     * Exercises isSet, parseURL, getAttr, stringEquals, booleanEquals,
     * substring, isValidHostLabel, and uriEncode with endpoint and error
     * results.
     *
     * @return array<string, mixed>
     */
    private static function regional(): array
    {
        $r = Bytecode::RESULT_OFFSET;

        return self::trait(
            parameters: [
                'Endpoint' => ['type' => 'String'],
                'Region' => ['type' => 'String'],
                'UseFips' => ['type' => 'Boolean', 'default' => false],
                'Bucket' => ['type' => 'String']
            ],
            conditions: [
                // 0
                ['fn' => 'isSet', 'argv' => [['ref' => 'Endpoint']]],
                // 1
                [
                    'fn' => 'parseURL',
                    'argv' => [['ref' => 'Endpoint']],
                    'assign' => 'url'
                ],
                // 2
                ['fn' => 'isSet', 'argv' => [['ref' => 'Region']]],
                // 3
                [
                    'fn' => 'booleanEquals',
                    'argv' => [['ref' => 'UseFips'], true]
                ],
                // 4
                [
                    'fn' => 'substring',
                    'argv' => [['ref' => 'Region'], 0, 3, false],
                    'assign' => 'prefix'
                ],
                // 5
                [
                    'fn' => 'stringEquals',
                    'argv' => [['ref' => 'prefix'], 'cn-']
                ],
                // 6
                [
                    'fn' => 'isValidHostLabel',
                    'argv' => [['ref' => 'Region'], false]
                ],
                // 7
                ['fn' => 'isSet', 'argv' => [['ref' => 'Bucket']]],
                // 8
                [
                    'fn' => 'uriEncode',
                    'argv' => [['ref' => 'Bucket']],
                    'assign' => 'encoded'
                ],
                // 9
                [
                    'fn' => 'stringEquals',
                    'argv' => [
                        [
                            'fn' => 'getAttr',
                            'argv' => [['ref' => 'url'], 'scheme']
                        ],
                        'http'
                    ]
                ]
            ],
            results: [
                // 1
                ['type' => 'error', 'error' => 'Invalid endpoint: {Endpoint}'],
                // 2
                [
                    'type' => 'endpoint',
                    'endpoint' => [
                        'url' => 'http://{url#authority}{url#path}',
                        'headers' => ['x-mode' => ['http']]
                    ]
                ],
                // 3
                ['type' => 'endpoint', 'endpoint' => ['url' => '{Endpoint}']],
                // 4
                ['type' => 'error', 'error' => 'Region is required'],
                // 5
                ['type' => 'error', 'error' => 'Invalid region: {Region}'],
                // 6
                [
                    'type' => 'endpoint',
                    'endpoint' => [
                        'url' => 'https://svc.{Region}.amazonaws.com.cn',
                        'properties' => ['partition' => 'aws-cn']
                    ]
                ],
                // 7
                [
                    'type' => 'endpoint',
                    'endpoint' => [
                        'url' => 'https://svc-fips.{Region}.amazonaws.com',
                        'headers' => ['x-fips' => ['true', '{Region}']],
                        'properties' => [
                            'authSchemes' => [
                                [
                                    'name' => 'sigv4',
                                    'signingName' => 'svc',
                                    'signingRegion' => '{Region}'
                                ]
                            ]
                        ]
                    ]
                ],
                // 8
                [
                    'type' => 'endpoint',
                    'endpoint' => [
                        'url' => 'https://svc.{Region}.amazonaws.com'
                    ]
                ],
                // 9
                [
                    'type' => 'endpoint',
                    'endpoint' => [
                        'url' => 'https://svc.{Region}.amazonaws.com/{encoded}'
                    ]
                ],
                // 10
                ['type' => 'error', 'error' => 'Invalid bucket']
            ],
            triples: [
                // ref 2
                [0, 3, 5],
                // ref 3
                [1, 4, $r + 1],
                // ref 4
                [9, $r + 2, $r + 3],
                // ref 5
                [2, 6, $r + 4],
                // ref 6
                [6, 7, $r + 5],
                // ref 7
                [4, 8, 9],
                // ref 8
                [5, $r + 6, 9],
                // ref 9
                [3, $r + 7, 10],
                // ref 10
                [7, 11, $r + 8],
                // ref 11
                [8, $r + 9, $r + 10]
            ],
            root: 2
        );
    }

    /**
     * Exercises split, getAttr on lists, coalesce, ite and not.
     *
     * @return array<string, mixed>
     */
    private static function collections(): array
    {
        $r = Bytecode::RESULT_OFFSET;

        return self::trait(
            parameters: [
                'Parts' => ['type' => 'String'],
                'Alt' => ['type' => 'String'],
                'Dual' => ['type' => 'Boolean', 'default' => false]
            ],
            conditions: [
                // 0
                ['fn' => 'isSet', 'argv' => [['ref' => 'Parts']]],
                // 1
                [
                    'fn' => 'split',
                    'argv' => [['ref' => 'Parts'], '.', 0],
                    'assign' => 'segments'
                ],
                // 2
                [
                    'fn' => 'getAttr',
                    'argv' => [['ref' => 'segments'], '[0]'],
                    'assign' => 'first'
                ],
                // 3
                [
                    'fn' => 'coalesce',
                    'argv' => [['ref' => 'Alt'], 'fallback'],
                    'assign' => 'chosen'
                ],
                // 4
                [
                    'fn' => 'ite',
                    'argv' => [['ref' => 'Dual'], 'dual', 'single'],
                    'assign' => 'mode'
                ],
                // 5
                [
                    'fn' => 'not',
                    'argv' => [
                        ['fn' => 'isSet', 'argv' => [['ref' => 'Alt']]]
                    ]
                ]
            ],
            results: [
                ['type' => 'error', 'error' => 'Parts is required'],
                ['type' => 'error', 'error' => 'Unusable parts: {Parts}'],
                [
                    'type' => 'endpoint',
                    'endpoint' => [
                        'url' => 'https://{first}.{chosen}-default.example'
                    ]
                ],
                [
                    'type' => 'endpoint',
                    'endpoint' => [
                        'url' => 'https://{first}.{chosen}.{mode}.example',
                        'properties' => ['segments' => '{first}']
                    ]
                ]
            ],
            triples: [
                [0, 3, $r + 1],
                [1, 4, $r + 2],
                [2, 5, $r + 2],
                [3, 6, $r + 2],
                [4, 7, $r + 2],
                [5, $r + 3, $r + 4]
            ],
            root: 2
        );
    }

    /**
     * @param array<string, mixed> $parameters
     * @param list<array<string, mixed>> $conditions
     * @param list<array<string, mixed>> $results
     * @param list<array{int, int, int}> $triples
     *
     * @return array<string, mixed>
     */
    private static function trait(
        array $parameters,
        array $results,
        array $triples,
        int $root,
        array $conditions = []
    ): array
    {
        $bytes = '';
        foreach ([[-1, 1, -1], ...$triples] as $triple) {
            foreach ($triple as $value) {
                $bytes .= \pack('N', $value & 0xFFFFFFFF);
            }
        }

        return [
            'parameters' => $parameters,
            'conditions' => $conditions,
            'results' => $results,
            'nodes' => \base64_encode($bytes),
            'nodeCount' => \count($triples) + 1,
            'root' => $root
        ];
    }
}
