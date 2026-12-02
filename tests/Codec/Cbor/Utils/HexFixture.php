<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Tests\Codec\Cbor\Utils;

/**
 * Decode hexadecimal test payloads into bytes.
 */
final class HexFixture
{
    private function __construct() {}

    /**
     * @throws \InvalidArgumentException If the input is not valid hexadecimal.
     */
    public static function decode(string $hex): string
    {
        $bytes = \hex2bin($hex);
        if ($bytes === false) {
            throw new \InvalidArgumentException('Invalid hexadecimal payload.');
        }

        return $bytes;
    }
}
