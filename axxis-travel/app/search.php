<?php

const SITE_NAME = 'Axxis Travels';
const SITE_ALTERNATE_NAME = 'Axxis Travel';
const HOME_SHARE_IMAGE = '/assets/images/axxis-social-preview.jpg';
const HOME_SHARE_DESCRIPTION = 'Compare Umrah packages from UK airports and request a personalised quote for your stay in Makkah and Madinah.';

// Production builds use the same validated origin as the release smoke test.
function searchSettings(): array {
    $origin = rtrim(getenv('PRODUCTION_URL') ?: '', '/');
    $verification = getenv('GOOGLE_SITE_VERIFICATION') ?: '';
    if ($origin && !preg_match('~^https://(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+com$~D', $origin)) {
        throw new RuntimeException('PRODUCTION_URL must be the HTTPS .com origin');
    }
    if ($verification && !preg_match('/^[a-zA-Z0-9_-]{10,200}$/D', $verification)) {
        throw new RuntimeException('Set only the public Search Console verification token');
    }
    return [$origin ?: 'https://axxistravel.com', $origin !== '', $verification];
}

function pageMetadata(string $page, ?array $package, string $service, ?array $section, ?array $servicePage): array {
    if ($page === 'Home') {
        return [
            SITE_NAME.' | Umrah Packages from the UK',
            'Compare Umrah packages from UK airports with Axxis Travels. Ask a UK Umrah travel agent about flights, Makkah and Madinah hotels, visas and transfers.',
            HOME_SHARE_IMAGE,
        ];
    }
    $subject = $package['title'] ?? ($service ?: 'your journey');
    $title = match ($page) {
        'Umrah Packages' => 'Umrah Packages from the UK | 3, 4 & 5-Star Hotels',
        'Umrah By Airport' => 'Umrah Packages by UK Departure Airport',
        'Family Umrah Packages' => 'Family & Group Umrah Packages from the UK',
        'Umrah and Holiday' => 'Umrah and Holiday Packages from the UK',
        'Blogs & Umrah Guide' => 'How to Choose an Umrah Package from the UK',
        'Hotels' => 'Hotels in Makkah, Madinah and Beyond',
        'Visa Assistance' => 'Umrah and Tourist Visa Assistance',
        'Flights' => 'Flights from the UK for Umrah and Holidays',
        'Transportation' => 'Umrah Airport Transfers and Private Transport',
        'Contact Us' => 'Contact a UK Umrah Travel Agent',
        'FAQs' => 'Umrah and travel FAQs for UK travellers',
        'About Us' => 'About our UK travel agency and Umrah services',
        'Package' => $subject,
        'Get a Quote' => 'Request a quote for '.$subject,
        default => $page,
    };
    $description = $section['description'] ?? $servicePage['intro'] ?? match ($page) {
        'About Us' => 'Meet Axxis Travels, a UK travel agency helping individuals, couples and families plan Umrah, international flights, holidays, hotels and visa applications.',
        'FAQs' => 'Find answers about Umrah packages from the UK, flights, hotels in Makkah and Madinah, visas, payments, cancellations and ATOL protection.',
        'Contact Us' => 'Contact Axxis Travels with questions about your Umrah journey, travel dates, visas or accommodation.',
        'Package' => $subject.'. '.implode(', ', packageStays($package)).'. '
            .($package['sample'] ? 'Illustrative itinerary.' : 'From '.packagePrice($package).'.').' Request a quote for your dates.',
        'Get a Quote' => 'Tell the team your preferred dates and travel requirements for '.$subject.'.',
        'Flights' => 'Request a quote for a return, one-way or multi-city flight from the UK. Compare airlines, cabin classes, dates and connecting flights with Axxis Travels.',
        'Transportation' => 'Plan airport transfers, private journeys and local transport during your pilgrimage.',
        'Other Travel Services' => 'Find hotel stays, international tours and guidance for a visa enquiry.',
        'Blogs & Umrah Guide' => 'Compare UK Umrah prices, flights, hotel locations and nights in each city. Find out what to ask your travel agent before you book.',
        'B2B Travel Agents' => 'Discuss travel trade enquiries and supplier partnerships with Axxis Travels.',
        default => 'Read the Axxis Travels '.strtolower($page).' page and find how to contact our team.',
    };
    $image = match (true) {
        $package !== null => coverPath(packagePhoto($package)).'.webp',
        $servicePage !== null => '/assets/images/services/'.$servicePage['hero'].'-1080.webp',
        $page === 'Flights' => '/assets/images/services/terminal-1440.webp',
        default => '/assets/images/madinah.webp',
    };
    return [$title.' | '.SITE_NAME, $description, $image];
}

function packageBreadcrumbs(string $origin, array $package): array {
    $links = [
        [SITE_NAME, linkpage('Home')],
        ['Umrah Packages', linkpage('Umrah Packages')],
        [$package['title'], linkpage('Package', ['id' => $package['id']])],
    ];
    $items = [];
    foreach ($links as $i => [$label, $path]) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => $origin.$path];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

function publishSearch(string $origin, bool $production, array $urls): void {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach ($urls as $url) $xml .= '  <url><loc>'.h($url).'</loc></url>'."\n";
    publish('/sitemap.xml', $xml."</urlset>\n");
    publish('/robots.txt', "User-agent: *\n".($production
        ? "Disallow: /api/\nSitemap: $origin/sitemap.xml\n"
        : "Disallow: /\n"));
}
