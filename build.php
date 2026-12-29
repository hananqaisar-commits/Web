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
require SOURCE.'/app/search.php';
require SOURCE.'/app/crawlers.php';
require SOURCE.'/views/components.php';
require SOURCE.'/views/forms.php';

$cfg = siteSettings();
$reviews = $cfg['reviews'];
$faqTopics = readContent('faqs');
$inventory = loadPackages($cfg['show_samples']);
require SOURCE.'/app/contact-links.php';

[$origin, $production, $verification] = searchSettings();
$language = $origin === GLOBAL_ORIGIN ? 'en' : 'en-GB';
prepareOutput();
publishAssets($inventory);

if ($production) {
    publish('/api/enquiry.php', file_get_contents(__DIR__.'/deploy/hostinger-enquiry.php'));
    publish('/api/enquiry-settings.php', '<?php return '.var_export([
        'origin' => $origin, 'info' => $email, 'support' => $supportEmail,
    ], true).";\n");
}
$agency = array_filter([
    '@context' => 'https://schema.org', '@type' => ['TravelAgency', 'LocalBusiness', 'Organization'],
    '@id' => $origin.'/#agency', 'name' => SITE_NAME, 'url' => $origin.'/',
    'alternateName' => SITE_ALTERNATE_NAME, 'legalName' => 'Axxis Travel Ltd',
    'logo' => $origin.'/assets/brand/axxis-travels-burgundy.svg',
    'image' => $origin.HOME_SHARE_IMAGE,
    'description' => 'UK travel agency arranging Umrah packages, flights, hotel stays, transfers and international holidays.',
    'address' => [
        '@type' => 'PostalAddress', 'streetAddress' => 'Maywood, Woodford New Road',
        'addressLocality' => 'Woodford Green', 'addressRegion' => 'England',
        'postalCode' => 'IG8 9DX', 'addressCountry' => 'GB',
    ],
    'identifier' => ['@type' => 'PropertyValue', 'propertyID' => 'Companies House', 'value' => '17582867'],
    'contactPoint' => $supportEmail ? [
        '@type' => 'ContactPoint', 'contactType' => 'customer support',
        'email' => $supportEmail, 'url' => $origin.linkpage('Contact Us'),
    ] : null,
    'areaServed' => 'United Kingdom', 'email' => $email, 'telephone' => $contactMethods['phone'][1] ?? null,
    'sameAs' => array_values(array_unique([COMPANY_REGISTER_URL, ...$socialLinks])),
]);
$website = [
    '@context' => 'https://schema.org', '@type' => 'WebSite',
    '@id' => $origin.'/#website', 'url' => $origin.'/',
    'name' => SITE_NAME, 'alternateName' => SITE_ALTERNATE_NAME,
    'inLanguage' => $language, 'publisher' => ['@id' => $agency['@id']],
];
$urls = [];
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
        $featuredRows = featuredPackages($inventory);
    } elseif ($catalogSection) {
        $group = $catalogSection['group'] ?? null;
        $packages = array_filter($inventory, fn($item) => !$group || $item['group'] === $group);
    }

    $canonical = $origin.$path;
    $indexable = $page !== 'Get a Quote' && !in_array($page, $policies, true)
        && empty($package['sample']) && (!$catalogSection || $packages);
    [$title, $description, $shareImage] = pageMetadata($page, $package, $enquiryService, $catalogSection, $servicePage);
    ob_start();
    require SOURCE.'/views/layout.php';
    $html = ob_get_clean();
    publish($path.'index.html', $html);
    if ($indexable) {
        $urls[$canonical] = ['title' => $title, 'date' => $production ? pageChanged($page, $catalogSection, $servicePage) : null];
        if ($production) {
            publish($path.'index.md', pageMarkdown($canonical, $title, $description, $html, $packages, $package, $faqTopics, $page));
        }
    }
    $pageCount++;
}

publishSearch($origin, $production, $urls);
foreach ([
    404 => ['Page not found', 'We couldn’t find that page. You can start again or browse our current packages.'],
    500 => ['Something went wrong', 'We couldn’t load this page. Please try again in a moment.'],
    503 => ['We’ll be back shortly', 'This service is temporarily unavailable. Please try again in a few minutes.'],
] as $status => [$errorTitle, $errorText]) {
    ob_start();
    require SOURCE.'/views/error.php';
    publish('/'.$status.'.html', ob_get_clean());
    $pageCount++;
}

echo "$pageCount static pages, ".count($inventory)." packages. Output: dist/\n";
