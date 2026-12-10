<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

namespace Smithy\Core\Model;

/**
 * Decides the same way for generated and loaded schemas whether the
 * endpoint rules of a service already bind an `@endpoint` host prefix.
 *
 * A bound prefix is left out of the operation schema, so the client does
 * not prepend a host part that the resolved endpoint already holds.
 *
 * @internal
 */
final class HostPrefixRule
{
    private const ENDPOINT_BDD_TRAIT = 'smithy.rules#endpointBdd';
    private const ENDPOINT_RULESET_TRAIT = 'smithy.rules#endpointRuleSet';
    private const CONTEXT_PARAM_TRAIT = 'smithy.rules#contextParam';

    private function __construct() {}

    /**
     * Return true when the endpoint rules bind each label of the prefix.
     *
     * A label is bound when its input member has `@contextParam` and an
     * endpoint URL of the service rules holds that parameter as `{Name}`.
     * A prefix with no label is never bound.
     *
     * @param mixed $endpointTrait Value of the operation's `@endpoint`.
     * @param array<string, array<string, mixed>> $inputMembers Input
     *     member name to definition.
     * @param array<string, mixed> $serviceTraits Traits of the service
     *     that contains the operation.
     */
    public static function isBoundByEndpointRules(
        mixed $endpointTrait,
        array $inputMembers,
        array $serviceTraits
    ): bool
    {
        $hostPrefix = \is_array($endpointTrait)
            ? $endpointTrait['hostPrefix'] ?? null
            : null;
        if (!\is_string($hostPrefix)
            || \preg_match_all('/\{([^}]+)\}/', $hostPrefix, $labels) === 0
        ) {
            return false;
        }

        $rules = $serviceTraits[self::ENDPOINT_BDD_TRAIT]
            ?? $serviceTraits[self::ENDPOINT_RULESET_TRAIT]
            ?? null;
        $urls = \is_array($rules) ? self::endpointUrls($rules) : [];
        foreach ($labels[1] as $label) {
            $member = $inputMembers[$label] ?? null;
            $parameter = \is_array($member)
                ? $member['traits'][self::CONTEXT_PARAM_TRAIT]['name'] ?? null
                : null;
            if (!\is_string($parameter)
                || !self::anyContains($urls, '{' . $parameter . '}')
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Collect the endpoint URL templates of a rule set or decision diagram.
     *
     * @param array<mixed> $rules Rule set, decision diagram or rule.
     *
     * @return list<string>
     */
    private static function endpointUrls(array $rules): array
    {
        $urls = [];
        $url = $rules['endpoint']['url'] ?? null;
        if (\is_string($url)) {
            $urls[] = $url;
        }

        foreach (['rules', 'results'] as $key) {
            foreach (\is_array($rules[$key] ?? null) ? $rules[$key] : []
                as $rule
            ) {
                if (\is_array($rule)) {
                    \array_push($urls, ...self::endpointUrls($rule));
                }
            }
        }

        return $urls;
    }

    /**
     * @param list<string> $urls
     */
    private static function anyContains(array $urls, string $needle): bool
    {
        foreach ($urls as $url) {
            if (\str_contains($url, $needle)) {
                return true;
            }
        }

        return false;
    }
}
