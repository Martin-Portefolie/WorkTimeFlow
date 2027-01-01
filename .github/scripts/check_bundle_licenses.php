<?php

declare(strict_types=1);

use Composer\InstalledVersions;

$root = dirname(__DIR__, 2);
$loader = require $root.'/vendor/autoload.php';
$bundles = require $root.'/config/bundles.php';
$lock = json_decode(file_get_contents($root.'/composer.lock'), true, flags: JSON_THROW_ON_ERROR);

// Resolve registered classes to their installed package, including bundles typed as libraries.
$licenses = [];
foreach (array_merge($lock['packages'], $lock['packages-dev']) as $package) {
    $directory = InstalledVersions::getInstallPath($package['name']);
    if ($directory && is_dir($directory)) {
        $licenses[realpath($directory)] = $package['license'] ?? [];
    }
}

foreach (array_keys($bundles) as $class) {
    $file = $loader->findFile($class);
    if (!$file) {
        throw new RuntimeException("Cannot locate registered bundle $class.");
    }
    $directory = dirname(realpath($file));
    while (!isset($licenses[$directory]) && dirname($directory) !== $directory) {
        $directory = dirname($directory);
    }
    if (($licenses[$directory] ?? []) !== ['MIT']) {
        throw new RuntimeException("Missing or non-MIT license for registered bundle $class.");
    }
}

printf("Verified MIT licenses for %d registered bundles.\n", count($bundles));
