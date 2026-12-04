#!/usr/bin/env php
<?php

/*
 * Copyright Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

/*
 * Compares what each src/<Package> uses with what its composer.json requires.
 * Tests and PHPStan run against the root install, which requires everything,
 * so a missing or stale per-package requirement only breaks someone who
 * installs that package alone.
 */

$root = \dirname(__DIR__);

$alwaysLoaded = ['Core', 'date', 'hash', 'json', 'pcre', 'random', 'Reflection', 'SPL', 'standard'];

$installedFile = "{$root}/vendor/composer/installed.json";
if (!\is_file($installedFile)) {
    \fwrite(STDERR, "vendor/composer/installed.json is missing; run composer install.\n");

    exit(2);
}

$readJson = static function (string $file): array {
    $decoded = \json_decode((string) \file_get_contents($file), true);
    if (!\is_array($decoded)) {
        \fwrite(STDERR, "{$file}: is not a JSON object\n");

        exit(2);
    }

    return $decoded;
};

$rootManifest = $readJson("{$root}/composer.json");

// Namespace prefix => composer package name, from our packages and vendor.
$prefixes = [];
$manifests = [];
foreach (\glob("{$root}/src/*/composer.json") ?: [] as $file) {
    $manifest = $readJson($file);
    $manifests[\dirname($file)] = $manifest;
    foreach (\array_keys($manifest['autoload']['psr-4'] ?? []) as $prefix) {
        $prefixes[$prefix] = $manifest['name'];
    }
}
$installed = $readJson($installedFile);
foreach ($installed['packages'] ?? [] as $package) {
    foreach (\array_keys($package['autoload']['psr-4'] ?? []) as $prefix) {
        $prefixes[$prefix] = $package['name'];
    }
}
\uksort($prefixes, static fn(string $a, string $b): int => \strlen($b) <=> \strlen($a));

$packageForName = static function (string $name) use ($prefixes): ?string {
    foreach ($prefixes as $prefix => $package) {
        if (\str_starts_with($name . '\\', $prefix)) {
            return $package;
        }
    }

    return null;
};

$extensionOf = static function (string $global): ?string {
    if (\function_exists($global)) {
        return (new \ReflectionFunction($global))->getExtensionName() ?: null;
    }
    if (\class_exists($global, false) || \interface_exists($global, false) || \enum_exists($global, false)) {
        return (new \ReflectionClass($global))->getExtensionName() ?: null;
    }

    return null;
};

$missingExtensions = [];
foreach (\array_keys($rootManifest['require'] ?? []) as $name) {
    if (\str_starts_with($name, 'ext-') && !\extension_loaded(\substr($name, 4))) {
        $missingExtensions[] = $name;
    }
}
if ($missingExtensions !== []) {
    // An unloaded extension makes its functions and classes invisible to the scan.
    \fwrite(STDERR, 'Extensions not loaded: ' . \implode(', ', $missingExtensions) . "\n");

    exit(2);
}

$rootSuggested = \array_keys($rootManifest['suggest'] ?? []);
$problems = [];

foreach ($manifests as $directory => $manifest) {
    $package = $manifest['name'];
    $relative = \substr($directory, \strlen($root) + 1);
    $declared = \array_keys($manifest['require'] ?? []);
    $optional = \array_merge(\array_keys($manifest['suggest'] ?? []), $rootSuggested);

    // Dependency name => first file that uses it.
    $used = [];
    $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        $path = $file->getPathname();
        $isPhp = \str_ends_with($path, '.php') || \str_ends_with($path, 'smithy-php-codegen');
        if (!$file->isFile() || !$isPhp) {
            continue;
        }

        $tokens = \PhpToken::tokenize((string) \file_get_contents($path));
        $significant = \array_values(\array_filter(
            $tokens,
            static fn(\PhpToken $t): bool => !$t->isIgnorable()
        ));
        $where = \substr($path, \strlen($root) + 1);

        foreach ($significant as $i => $token) {
            $previous = $significant[$i - 1] ?? null;
            $next = $significant[$i + 1] ?? null;
            $name = null;

            if ($token->is([\T_NAME_QUALIFIED, \T_NAME_FULLY_QUALIFIED])) {
                $name = \ltrim($token->text, '\\');
                if (!\str_contains($name, '\\')) {
                    $name = null;
                }
            }
            if ($name !== null) {
                $owner = $packageForName($name);
                if ($owner !== null && $owner !== $package) {
                    $used[$owner] ??= $where;
                }
                continue;
            }

            $global = null;
            if ($token->is(\T_NAME_FULLY_QUALIFIED)) {
                $global = \ltrim($token->text, '\\');
            } elseif ($token->is(\T_STRING) && $previous?->is(\T_USE) && $next?->text === ';') {
                $global = $token->text;
            } elseif ($token->is(\T_STRING) && $next?->text === '(' && $previous !== null
                && !$previous->is([\T_OBJECT_OPERATOR, \T_NULLSAFE_OBJECT_OPERATOR, \T_DOUBLE_COLON, \T_FUNCTION, \T_NEW])
            ) {
                $global = $token->text;
            }
            if ($global !== null && !\str_contains($global, '\\')) {
                $extension = $extensionOf($global);
                if ($extension !== null && !\in_array($extension, $alwaysLoaded, true)) {
                    $used['ext-' . \strtolower($extension)] ??= $where;
                }
            }
        }
    }

    foreach ($used as $dependency => $where) {
        if (!\in_array($dependency, $declared, true) && !\in_array($dependency, $optional, true)) {
            $problems[] = "{$relative}/composer.json: {$dependency} is used in {$where} but is not in require";
        }
    }
    foreach ($declared as $dependency) {
        $alwaysLoadedExtension = \str_starts_with($dependency, 'ext-')
            && \in_array(\substr($dependency, 4), $alwaysLoaded, true);
        if ($dependency !== 'php' && !$alwaysLoadedExtension && !isset($used[$dependency])) {
            $problems[] = "{$relative}/composer.json: {$dependency} is in require but never used";
        }
    }
}

if ($problems === []) {
    echo "Declared dependencies match usage in " . \count($manifests) . " packages.\n";

    exit(0);
}

\sort($problems);
\fwrite(STDERR, \implode("\n", $problems) . "\n");

exit(1);
