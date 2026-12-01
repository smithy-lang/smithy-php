<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Client\Waiter\Generated\Waiter\Operation;

use Smithy\Core\Serde\Schema;
use Smithy\Core\Serde\SerializableStructInterface;
use Smithy\Core\Shape\OperationInterface;
use Smithy\Core\Shape\ShapeType;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Exception\WaiterException;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Input\GetThingInput;
use Smithy\Tests\Client\Waiter\Generated\Waiter\Output\GetThingOutput;

final class GetThingOperation implements OperationInterface
{
    public const NAME = 'GetThing';
    public const ID = 'smithy.waiter#GetThing';
    public const SERVICE_ID = 'smithy.waiter#Waiter';
    public const INPUT_CLASS = GetThingInput::class;
    public const OUTPUT_CLASS = GetThingOutput::class;
    public const AUTH_SCHEMES = [
        'smithy.api#noAuth'
    ];
    public const ERRORS = [];

    private static ?self $INSTANCE = null;
    private static ?Schema $SCHEMA = null;

    public static function instance(): self
    {
        return self::$INSTANCE ??= new self();
    }

    private function __construct() {}

    public function getName(): string
    {
        return self::NAME;
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function getServiceId(): string
    {
        return self::SERVICE_ID;
    }

    public function getServiceExceptionClass(): string
    {
        return WaiterException::class;
    }

    public function getRuntimeIdentity(): string
    {
        return self::class;
    }

    public function getEffectiveAuthSchemes(): array
    {
        return self::AUTH_SCHEMES;
    }

    /**
     * Get the shape schema.
     */
    public static function schema(): Schema
    {
        return self::$SCHEMA ??= new Schema(
            id: 'smithy.waiter#GetThing',
            type: ShapeType::Operation,
            traits: [
                Schema::T_WAITABLE => [
                    'ThingReady' => [
                        'documentation' => 'Wait until the thing is ready.',
                        'minDelay' => 1,
                        'maxDelay' => 2,
                        'acceptors' => [
                            [
                                'state' => 'failure',
                                'matcher' => [
                                    'output' => [
                                        'path' => 'status',
                                        'expected' => 'failed',
                                        'comparator' => 'stringEquals'
                                    ]
                                ],
                                'message' => 'failureReason'
                            ],
                            [
                                'state' => 'success',
                                'matcher' => [
                                    'output' => [
                                        'path' => 'status',
                                        'expected' => 'ready',
                                        'comparator' => 'stringEquals'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        );
    }

    public function getSchema(): Schema
    {
        return self::schema();
    }

    public static function inputSchema(): Schema
    {
        return GetThingInput::schema();
    }

    public function getInputSchema(): Schema
    {
        return self::inputSchema();
    }

    public static function outputSchema(): Schema
    {
        return GetThingOutput::schema();
    }

    public function getOutputSchema(): Schema
    {
        return self::outputSchema();
    }

    /**
     * @return list<Schema> Modeled error schemas.
     */
    public function getErrorSchemas(): array
    {
        return [];
    }

    public function createInput(array $members): SerializableStructInterface
    {
        return GetThingInput::fromMembers($members);
    }

    public function createOutput(array $members): SerializableStructInterface
    {
        return GetThingOutput::fromMembers($members);
    }

    public function getRequestTarget(): ?string
    {
        return null;
    }

    public function resolveErrorSchema(string $discriminator): ?Schema
    {
        return null;
    }

    public function getInputStreamMember(): ?Schema
    {
        return null;
    }

    public function getOutputStreamMember(): ?Schema
    {
        return null;
    }
}
