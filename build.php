<?php
// Generate the public site from local content. Only dist/ is published.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Europe/London');
set_error_handler(static function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});

const SOURCE = __DIR__.'/axxis-travel';
require SOURCE.'/app/shared.php';
require SOURCE.'/app/services.php';
require SOURCE.'/app/catalog-settings.php';
require SOURCE.'/app/routes.php';
require SOURCE.'/app/assets.php';
require SOURCE.'/app/content.php';
require SOURCE.'/app/output.php';
require SOURCE.'/views/components.php';
require SOURCE.'/views/forms.php';

$cfg = siteSettings();
$siteKey = getenv('PUBLIC_TURNSTILE_SITE_KEY') ?: '';
$reviews = $cfg['reviews'];
$inventory = loadPackages($cfg['show_samples']);
require SOURCE.'/app/contact-links.php';

prepareOutput();
publishAssets($inventory);

$pageCount = 0;
foreach (siteRoutes($inventory) as $path => $route) {
    $page = $route['page'];
    $package = $route['package'] ?? null;
    $enquiryService = $route['service'] ?? '';
    $home = $page === 'Home';
    $servicePage = $travelServices[$page] ?? null;
    $catalogSection = $catalogSections[$page] ?? null;
    $packages = [];
    if ($home) {
        $packages = featuredPackages($inventory);
    } elseif ($catalogSection) {
        $group = $catalogSection['group'] ?? null;
        $packages = array_filter($inventory, fn($item) => !$group || $item['group'] === $group);
    }

    ob_start();
    require SOURCE.'/views/layout.php';
    publish(str_ends_with($path, '/') ? $path.'index.html' : $path, ob_get_clean());
    $pageCount++;
}

echo "$pageCount static pages, ".count($inventory)." packages. Output: dist/\n";
