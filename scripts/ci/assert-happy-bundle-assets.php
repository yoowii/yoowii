<?php

declare(strict_types=1);

$public = rtrim($argv[1] ?? 'public', '/');
$baseUrl = isset($argv[2]) ? rtrim($argv[2], '/') : null;
$paths = ['/bundles/tinymce/ext/tinymce/tinymce.min.js'];

foreach (['syliushappycmsplugin', 'syliuseasycrudplugin'] as $bundle) {
    $manifestPath = $public . '/bundles/' . $bundle . '/manifest.json';
    $contents = @file_get_contents($manifestPath);
    if (false === $contents) {
        throw new RuntimeException('Missing manifest: ' . $manifestPath);
    }
    $manifest = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($manifest) || [] === $manifest) {
        throw new RuntimeException('Empty or invalid manifest: ' . $manifestPath);
    }
    if ('syliushappycmsplugin' === $bundle) {
        foreach (['page-builder.css', 'page-builder.js', 'page-builder-preview.js', 'media-form.css', 'media-form.js', 'dist/placeholder-image.webp'] as $required) {
            if (!isset($manifest[$required])) {
                throw new RuntimeException('Missing required manifest entry: ' . $required);
            }
        }
    }
    foreach ($manifest as $path) {
        if (!is_string($path) || !str_starts_with($path, '/bundles/' . $bundle . '/') || str_contains($path, '..')) {
            throw new RuntimeException('Invalid asset path in ' . $manifestPath);
        }
        $paths[] = $path;
    }
}

foreach (array_unique($paths) as $path) {
    $intentionallyEmpty = in_array(basename($path), ['empty.css', 'empty.js'], true) && str_contains($path, '/easy-media/');
    if (!is_file($public . $path) || (!$intentionallyEmpty && 0 === filesize($public . $path))) {
        throw new RuntimeException('Missing or empty asset: ' . $path);
    }
    if (null !== $baseUrl) {
        $context = stream_context_create(['http' => ['ignore_errors' => true, 'follow_location' => 0, 'timeout' => 10]]);
        $body = @file_get_contents($baseUrl . $path, false, $context);
        if (false === $body || !isset($http_response_header[0]) || 1 !== preg_match('/^HTTP\/\S+ 200\b/', $http_response_header[0])) {
            throw new RuntimeException('Asset HTTP request failed: ' . $path);
        }
    }
}

echo sprintf("PASS: %d bundle assets exist%s\n", count(array_unique($paths)), null === $baseUrl ? '' : ' and return HTTP 200');
