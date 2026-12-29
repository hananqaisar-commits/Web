<?php

// Use source history, never the checkout time. A source archive without Git can
// still be previewed without claiming every page changed on the day of restore.
function pageChanged(string $page, ?array $catalog, ?array $service): ?string {
    static $dates = [];
    $root = dirname(__DIR__, 2);
    if (!file_exists($root.'/.git')) return null;
    if (isset($dates[$page])) return $dates[$page];
    $sources = ['axxis-travel/app/search.php', 'axxis-travel/views/layout.php', 'axxis-travel/app/routes.php'];
    $views = match (true) {
        $catalog !== null => ['catalog', 'catalog-results'],
        $service !== null => ['travel-service'],
        default => match ($page) {
            'Home' => ['home'], 'FAQs' => ['faqs'], 'Flights' => ['flights'],
            'About Us' => ['about'], 'Contact Us' => ['contact'],
            'Blogs & Umrah Guide' => ['umrah-guide'],
            default => ['pages'],
        }
    };
    foreach ($views as $view) $sources[] = "axxis-travel/views/$view.php";
    if ($service) $sources[] = 'axxis-travel/app/services.php';
    if ($catalog || in_array($page, ['Home', 'Package', 'Blogs & Umrah Guide'], true)) {
        array_push($sources, 'content/packages.json', 'axxis-travel/app/catalog-settings.php', 'axxis-travel/views/components.php');
    }
    if (in_array($page, ['Home', 'FAQs'], true)) $sources[] = 'content/faqs.json';
    if (in_array($page, ['Home', 'About Us', 'Contact Us'], true)) array_push($sources, 'content/site.json', 'build.php');
    $command = 'git -C '.escapeshellarg($root).' log -1 --format=%cs -- '.implode(' ', array_map('escapeshellarg', $sources));
    $date = exec($command);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string)$date)) throw new RuntimeException("Missing source date for $page");
    return $dates[$page] = $date;
}

// Build a public reading copy without forms, scripts, tracking URLs or user data.
function pageMarkdown(string $url, string $title, string $description, string $html, array $packages,
                      ?array $package, array $faqTopics, string $page): string {
    global $contactMethods, $supportEmail, $airlines;
    $base = 'https://'.parse_url($url, PHP_URL_HOST);
    $lines = ["# $title", "[View this page]($url)", $description];
    if ($package) {
        $lines[] = '- '.implode("\n- ", packageFacts($package));
        $lines[] = $package['details'];
    } elseif ($packages) {
        $offers = [];
        foreach ($packages as $item) {
            if ($item['sample']) continue;
            $link = $base.linkpage('Package', ['id' => $item['id']]);
            $offers[] = "- [{$item['title']}]($link) — from ".packagePrice($item);
        }
        $lines[] = implode("\n", $offers);
    } elseif ($page === 'FAQs') {
        foreach ($faqTopics as $topic => $questions) {
            $lines[] = "## $topic";
            foreach ($questions as $item) {
                $lines[] = '### '.$item['question'];
                $lines[] = $item['answer'];
            }
        }
    } elseif ($page === 'Contact Us') {
        foreach ($contactMethods as [$label, $value, $href]) {
            $lines[] = $label === 'WhatsApp' ? "[Chat on WhatsApp]($href)" : "$label: $value";
        }
        if ($supportEmail) $lines[] = "Existing bookings: $supportEmail";
    } elseif ($page === 'Home') {
        foreach (['Umrah Packages', 'Umrah By Airport', 'Ramadan Umrah Packages', 'Family Umrah Packages',
                  'Flights', 'International Tours', 'Hotels', 'Visa Assistance', 'FAQs', 'About Us'] as $name) {
            $lines[] = "[$name](".$base.linkpage($name).')';
        }
    } else {
        $main = explode('</main>', explode('<main id="content">', $html, 2)[1], 2)[0];
        $main = preg_replace('~<(form|dialog|script|template)\b[^>]*>.*?</\1>~s', '', $main);
        preg_match_all('~<(h2|h3|p)\b[^>]*>(.*?)</\1>~s', $main, $matches, PREG_SET_ORDER);
        foreach ($matches as [, $tag, $body]) {
            $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if ($text !== '' && $text !== $description) {
                if ($page === 'Flights' && $text === 'Airlines you can ask about') $text .= "\n\n".implode(', ', $airlines);
                $lines[] = match ($tag) { 'h2' => '## ', 'h3' => '### ', default => '' }.$text;
            }
        }
    }
    $lines[] = "[Contact Axxis Travels]($base/contact/)";
    return implode("\n\n", $lines)."\n";
}

function publishSearch(string $origin, bool $production, array $urls): void {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    $guide = "# Axxis Travels\n\n> UK travel agency arranging Umrah packages, flights, hotels, international tours and visa assistance. Confirm prices and availability with the team before booking.\n\n## Travel services and support\n\n";
    foreach ($urls as $url => $entry) {
        $modified = $entry['date'] ? '<lastmod>'.$entry['date'].'</lastmod>' : '';
        $xml .= '  <url><loc>'.h($url).'</loc>'.$modified."</url>\n";
        if (!str_starts_with($url, $origin.'/package/')) {
            $guide .= '- ['.$entry['title'].']('.$url."index.md)\n";
        }
    }
    publish('/sitemap.xml', $xml."</urlset>\n");
    if (!$production) {
        publish('/robots.txt', "User-agent: *\nDisallow: /\n");
        return;
    }
    publish('/llms.txt', $guide."\n## Directory\n\n- [All public pages and package URLs]($origin/sitemap.xml)\n");
    publish('/robots.txt', "User-agent: *\nDisallow: /api/\nContent-Signal: search=yes, ai-input=yes, ai-train=no\n\nSitemap: $origin/sitemap.xml\n");
}
