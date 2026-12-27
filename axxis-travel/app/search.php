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
            'Plan your Umrah with Axxis Travels. Compare packages from UK airports, explore hotels in Makkah and Madinah and request a personalised quote.',
            HOME_SHARE_IMAGE,
        ];
    }
    $subject = $package['title'] ?? ($service ?: 'your journey');
    $title = match ($page) {
        'Package' => $subject,
        'Get a Quote' => 'Request a quote for '.$subject,
        default => $page,
    };
    $description = $section['description'] ?? $servicePage['intro'] ?? match ($page) {
        'About Us' => 'Meet Axxis Travels and see how we help you plan Umrah, international tours, hotel stays and visa enquiries.',
        'Contact Us' => 'Contact Axxis Travels with questions about your Umrah journey, travel dates, visas or accommodation.',
        'Package' => $subject.'. '.(!empty($package['sample']) ? 'Illustrative itinerary.' : 'From '.packagePrice($package).'.').' Compare your stay in Makkah and Madinah and request a quote.',
        'Get a Quote' => 'Tell the team your preferred dates and travel requirements for '.$subject.'.',
        'Flights' => 'Ask about flights from UK airports, connections, travel dates and baggage options.',
        'Transportation' => 'Plan airport transfers, private journeys and local transport during your pilgrimage.',
        'Other Travel Services' => 'Find hotel stays, international tours and guidance for a visa enquiry.',
        'Blogs & Umrah Guide' => 'Prepare for Umrah with a checklist for travel documents, visas and hotel locations.',
        'B2B Travel Agents' => 'Discuss travel trade enquiries and supplier partnerships with Axxis Travels.',
        default => 'Read the Axxis Travels '.strtolower($page).' page and find how to contact our team.',
    };
    $image = match (true) {
        $package !== null => coverPath(packagePhoto($package)).'.webp',
        $servicePage !== null => '/assets/images/services/'.$servicePage['hero'].'-1080.webp',
        default => '/assets/images/madinah.webp',
    };
    return [$title.' | '.SITE_NAME, $description, $image];
}

function publishSearch(string $origin, bool $production, array $urls): void {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach ($urls as $url) $xml .= '  <url><loc>'.h($url).'</loc></url>'."\n";
    publish('/sitemap.xml', $xml."</urlset>\n");
    publish('/robots.txt', "User-agent: *\n".($production
        ? "Disallow: /api/\nSitemap: $origin/sitemap.xml\n"
        : "Disallow: /\n"));
}
