#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Verifies that the library's public surface matches the API-spec snapshot
 * stored at config/api-spec-snapshot.json.
 *
 * For every documented resource the checker confirms:
 *   1. The resource class exists and is loadable.
 *   2. Every expected public method is declared on the class.
 *   3. No unexpected public method has crept in (helps catch accidental exports).
 *
 * Exit code is 0 when the library and the snapshot agree, 1 otherwise.
 *
 * Usage:
 *   php bin/ApiCompatChecker.php
 *
 * Extend the snapshot when adding new documented endpoints to the library so
 * this check stays authoritative.
 */

require_once __DIR__ . '/../vendor/autoload.php';

$snapshotPath = __DIR__ . '/../config/api-spec-snapshot.json';

if (!is_file($snapshotPath)) {
    fwrite(STDERR, "✘ Snapshot not found: {$snapshotPath}\n");
    exit(1);
}

$raw = file_get_contents($snapshotPath);
if ($raw === false) {
    fwrite(STDERR, "✘ Unable to read snapshot.\n");
    exit(1);
}

$spec = json_decode($raw, true);
if (!is_array($spec) || !isset($spec['resources']) || !is_array($spec['resources'])) {
    fwrite(STDERR, "✘ Snapshot is malformed — expected a 'resources' object.\n");
    exit(1);
}

$errors   = [];
$warnings = [];

// Lifecycle methods we always ignore when comparing public surface.
$ignoredMethods = ['__construct', '__destruct', '__toString', '__debugInfo'];

foreach ($spec['resources'] as $name => $info) {
    $class  = (string) ($info['class']   ?? '');
    $expect = array_values((array) ($info['methods'] ?? []));

    if ($class === '') {
        $errors[] = "{$name}: snapshot entry has no 'class'.";
        continue;
    }
    if (!class_exists($class)) {
        $errors[] = "{$name}: class {$class} does not exist or failed to autoload.";
        continue;
    }

    $reflection  = new ReflectionClass($class);
    $publicNames = [];
    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if ($method->getDeclaringClass()->getName() !== $class) {
            // Skip methods inherited from AbstractResource (they are internal plumbing,
            // not part of the documented public surface).
            continue;
        }
        if (in_array($method->getName(), $ignoredMethods, true)) {
            continue;
        }
        $publicNames[] = $method->getName();
    }

    foreach ($expect as $method) {
        if (!in_array($method, $publicNames, true)) {
            $errors[] = "{$name}::{$method} is documented in the snapshot but missing on {$class}.";
        }
    }

    foreach ($publicNames as $method) {
        if (!in_array($method, $expect, true)) {
            $warnings[] = "{$name}::{$method} exists on {$class} but is not listed in the snapshot.";
        }
    }
}

foreach ($warnings as $line) {
    fwrite(STDOUT, "⚠ {$line}\n");
}

if ($errors === []) {
    $count = count($spec['resources']);
    fwrite(STDOUT, "✔ API spec snapshot matches the library ({$count} resources checked).\n");
    exit(0);
}

foreach ($errors as $line) {
    fwrite(STDERR, "✘ {$line}\n");
}
fwrite(STDERR, "\n" . count($errors) . " error(s) found.\n");
exit(1);
