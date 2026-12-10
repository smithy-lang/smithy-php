<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Core\Model\Utils;

/**
 * Build models whose operation carries `@endpoint` with a host prefix.
 *
 * The generated and the loaded schema tests share these models, so both
 * schema paths answer the same cases.
 */
final class HostPrefixModelFixture
{
    public const SERVICE_ID = 'example#Control';
    public const OPERATION_ID = 'example#GetThing';
    public const INPUT_ID = 'example#GetThingInput';

    private function __construct() {}

    /**
     * Cases for the rule that drops a prefix the endpoint rules bind.
     *
     * @return array<string, array{array<string, mixed>, bool}> Case name to
     *     the model and true when the operation keeps `@endpoint`.
     */
    public static function ruleCases(): array
    {
        $boundUrl = 'https://{AccountId}.control.example.com';

        return [
            'label bound by a rule set url' => [
                self::model('{AccountId}.', ['AccountId' => 'AccountId'], [
                    'https://control.example.com',
                    $boundUrl
                ]),
                false
            ],
            'label bound by a decision diagram url' => [
                self::model(
                    '{AccountId}.',
                    ['AccountId' => 'AccountId'],
                    [$boundUrl],
                    true
                ),
                false
            ],
            'label bound through a renamed parameter' => [
                self::model('{Account}.', ['Account' => 'AccountId'], [
                    $boundUrl
                ]),
                false
            ],
            'label member without context parameter' => [
                self::model('{AccountId}.', ['AccountId' => null], [
                    $boundUrl
                ]),
                true
            ],
            'context parameter in no url' => [
                self::model('{AccountId}.', ['AccountId' => 'AccountId'], [
                    'https://control.example.com'
                ]),
                true
            ],
            'one of two labels not bound' => [
                self::model(
                    '{AccountId}-{Name}.',
                    ['AccountId' => 'AccountId', 'Name' => null],
                    [$boundUrl]
                ),
                true
            ],
            'prefix without label' => [
                self::model('data.', ['AccountId' => 'AccountId'], [
                    $boundUrl
                ]),
                true
            ],
            'url holds a longer parameter name' => [
                self::model('{AccountId}.', ['AccountId' => 'AccountId'], [
                    'https://{AccountIdSuffix}.control.example.com'
                ]),
                true
            ],
            'first containing service has no rules' => [
                self::withOtherService(
                    self::model(
                        '{AccountId}.',
                        ['AccountId' => 'AccountId'],
                        [$boundUrl]
                    ),
                    true
                ),
                true
            ],
            'first containing service binds the label' => [
                self::withOtherService(
                    self::model(
                        '{AccountId}.',
                        ['AccountId' => 'AccountId'],
                        [$boundUrl]
                    ),
                    false
                ),
                false
            ]
        ];
    }

    /**
     * Add a second service with no endpoint rules that also contains the
     * operation.
     *
     * @param array<string, mixed> $model
     * @param bool $first True to put the new service before the service
     *     with the rules, so that it is the first containing service.
     *
     * @return array<string, mixed>
     */
    public static function withOtherService(array $model, bool $first): array
    {
        $other = [
            'example#Other' => [
                'type' => 'service',
                'version' => '2026-12-01',
                'operations' => [
                    ['target' => self::OPERATION_ID]
                ],
                'traits' => []
            ]
        ];
        $model['shapes'] = $first
            ? $other + $model['shapes']
            : $model['shapes'] + $other;

        return $model;
    }

    /**
     * Return a model whose service has no endpoint rules.
     *
     * @param array<string, mixed> $model
     *
     * @return array<string, mixed>
     */
    public static function withoutEndpointRules(array $model): array
    {
        $model['shapes'][self::SERVICE_ID]['traits'] = [];

        return $model;
    }

    /**
     * Build a model with one service, one operation and its input.
     *
     * @param array<string, string|null> $members Input member name to the
     *     name of its `@contextParam`, or null for no context parameter.
     * @param list<string> $urls Endpoint URLs of the service rules.
     * @param bool $decisionDiagram True to model the rules as
     *     `@endpointBdd` instead of `@endpointRuleSet`.
     *
     * @return array<string, mixed>
     */
    public static function model(
        string $hostPrefix,
        array $members = [],
        array $urls = [],
        bool $decisionDiagram = false
    ): array
    {
        $inputMembers = [];
        foreach ($members as $name => $parameter) {
            $traits = ['smithy.api#hostLabel' => []];
            if ($parameter !== null) {
                $traits['smithy.rules#contextParam'] = ['name' => $parameter];
            }
            $inputMembers[$name] = [
                'target' => 'smithy.api#String',
                'traits' => $traits
            ];
        }

        $endpoints = [];
        foreach ($urls as $url) {
            $endpoints[] = [
                'type' => 'endpoint',
                'conditions' => [],
                'endpoint' => ['url' => $url]
            ];
        }
        $serviceTraits = $decisionDiagram
            ? [
                'smithy.rules#endpointBdd' => [
                    'version' => '1.1',
                    'parameters' => [],
                    'conditions' => [],
                    'results' => $endpoints
                ]
            ]
            : [
                'smithy.rules#endpointRuleSet' => [
                    'version' => '1.0',
                    'parameters' => [],
                    'rules' => [
                        [
                            'type' => 'tree',
                            'conditions' => [],
                            'rules' => $endpoints
                        ]
                    ]
                ]
            ];

        return [
            'smithy' => '2.0',
            'shapes' => [
                self::SERVICE_ID => [
                    'type' => 'service',
                    'version' => '2026-12-01',
                    'operations' => [
                        ['target' => self::OPERATION_ID]
                    ],
                    'traits' => $serviceTraits
                ],
                self::OPERATION_ID => [
                    'type' => 'operation',
                    'input' => ['target' => self::INPUT_ID],
                    'traits' => [
                        'smithy.api#endpoint' => [
                            'hostPrefix' => $hostPrefix
                        ]
                    ]
                ],
                self::INPUT_ID => [
                    'type' => 'structure',
                    'members' => $inputMembers,
                    'traits' => ['smithy.api#input' => []]
                ]
            ]
        ];
    }
}
