<?php

function assetUrl(string $name): string {
    static $versions = [];
    $path = '/assets/'.$name;
    $versions[$name] ??= substr(hash_file('sha256', dirname(__DIR__).$path), 0, 12);
    return $path.'?v='.$versions[$name];
}

function coverPath(string $photo): string {
    $directory = str_starts_with($photo, 'cover-') ? 'package-covers/' : '';
    return '/assets/images/'.$directory.$photo;
}

function publishAssets(array $inventory, bool $preview): void {
    publish(HOME_SHARE_IMAGE, file_get_contents(dirname(__DIR__).HOME_SHARE_IMAGE));

    // Only publish artwork that can be used by this build, including quote-only fallback cards.
    $photos = ['hero-arch', 'hero-haram', 'hero-haram-sm', 'hero-sky', 'makkah-portrait', 'madinah', 'tower', 'kaaba-evening', 'madinah-dawn'];
    $covers = $inventory ? array_column($inventory, 'photo') : ['courtyard', 'hotels'];
    foreach (array_unique([...$photos, ...$covers]) as $photo) {
        $path = coverPath($photo);
        publish($path.'.webp', file_get_contents(dirname(__DIR__).$path.'.webp'));
        if (is_file(dirname(__DIR__).$path.'-420.webp')) {
            publish($path.'-420.webp', file_get_contents(dirname(__DIR__).$path.'-420.webp'));
        }
    }

    $directory = dirname(__DIR__).'/assets/';
    $patterns = ['*.css', '*.js', 'images/services/*.webp', 'vendor/*.js', 'vendor/*.css', 'vendor/*-LICENSE.txt',
              'fonts/*.woff2', 'fonts/*-LICENSE.txt', 'brand/axxis-travels-burgundy.svg', 'brand/axxis-favicon.png',
              'brand/Digital_Glyph_Green_RGB_2026.svg', 'brand/Digital_Glyph_White_RGB_2026.svg'];
    if ($preview) array_push($patterns, 'footer-preview/*.jpg', 'footer-preview/*.svg', 'footer-preview/*-LICENSE.txt');
    foreach ($patterns as $pattern) {
        foreach (glob($directory.$pattern) as $file) {
            if (!is_link($file)) publish('/assets/'.substr($file, strlen($directory)), file_get_contents($file));
        }
    }
}
