<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Client\Endpoint\Expr;

use Smithy\Client\Endpoint\Bytecode\Evaluator;
use Smithy\Core\Endpoint\EndpointAuthScheme;

/**
 * Value helpers shared by lowered closures and emitted source.
 *
 * Each helper takes untyped input and applies the same type guards as the
 * matching bytecode opcode.
 *
 * @internal
 */
final class ExprRuntime
{
    private function __construct() {}

    public static function stringEquals(mixed $a, mixed $b): bool
    {
        return \is_string($a) && $a === $b;
    }

    public static function booleanEquals(mixed $a, mixed $b): bool
    {
        return \is_bool($a) && $a === $b;
    }

    public static function substring(
        mixed $s,
        mixed $start,
        mixed $end,
        mixed $reverse
    ): ?string
    {
        if (!\is_string($s) || !\is_int($start) || !\is_int($end)) {
            return null;
        }

        return Evaluator::substring($s, $start, $end, (bool) $reverse);
    }

    public static function uriEncode(mixed $s): ?string
    {
        return \is_string($s) ? \rawurlencode($s) : null;
    }

    public static function isValidHostLabel(mixed $s, mixed $allowDots): bool
    {
        return \is_string($s)
            && Evaluator::isValidHostLabel($s, $allowDots === true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function parseUrl(mixed $url): ?array
    {
        return \is_string($url) ? Evaluator::parseUrl($url) : null;
    }

    /**
     * Read a property and index path from an array value.
     *
     * @param list<string|int> $steps
     */
    public static function path(mixed $target, array $steps): mixed
    {
        foreach ($steps as $step) {
            if (!\is_array($target)) {
                return null;
            }
            if (\is_int($step) && $step < 0) {
                $step = \count($target) + $step;
            }
            $target = $target[$step] ?? null;
        }

        return $target;
    }

    /**
     * @param array<mixed> $values
     */
    public static function isStringList(array $values): bool
    {
        if (!\array_is_list($values)) {
            return false;
        }
        foreach ($values as $value) {
            if (!\is_string($value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return the URL string for a result's URL value.
     */
    public static function url(mixed $url): string
    {
        if (\is_string($url)) {
            return $url;
        }
        if (\is_array($url) && isset($url['scheme'], $url['authority'])) {
            return $url['scheme'] . '://' . $url['authority']
                . ($url['path'] ?? '');
        }

        return (string) $url;
    }

    /**
     * @param array<string, string> $ids Raw auth scheme names to shape IDs.
     *
     * @return list<EndpointAuthScheme>
     */
    public static function authSchemes(mixed $properties, array $ids): array
    {
        $entries = \is_array($properties)
            ? ($properties['authSchemes'] ?? null)
            : null;
        if (!\is_array($entries)) {
            return [];
        }

        $schemes = [];
        foreach ($entries as $entry) {
            if (!\is_array($entry)) {
                continue;
            }
            $name = $entry['name'] ?? null;
            if (!\is_string($name) || $name === '') {
                continue;
            }
            unset($entry['name']);
            $schemes[] = new EndpointAuthScheme($ids[$name] ?? $name, $entry);
        }

        return $schemes;
    }

    /**
     * @return array<string, string>
     */
    public static function headers(mixed $headers): array
    {
        if (!\is_array($headers) || $headers === []) {
            return [];
        }
        $out = [];
        foreach ($headers as $name => $value) {
            $out[$name] = \is_array($value)
                ? \implode(', ', $value)
                : (string) $value;
        }

        return $out;
    }
}
