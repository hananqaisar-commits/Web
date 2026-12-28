<?php

function readContent(string $name): array {
    $json = file_get_contents(dirname(__DIR__, 2).'/content/'.$name.'.json');
    return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
}

function siteSettings(): array {
    $settings = readContent('site');
    foreach (['email', 'whatsapp'] as $field) {
        $override = getenv('PUBLIC_'.strtoupper($field));
        if ($override === false) continue;
        $settings[$field] = $override;
        if ($field === 'whatsapp') $settings['whatsapp_url'] = '';
    }
    foreach (['email', 'support_email'] as $field) {
        if ($settings[$field] !== '' && !filter_var($settings[$field], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid public '.$field);
        }
    }
    if ($settings['whatsapp'] !== '' && !preg_match('/^[1-9][0-9]{6,14}$/D', $settings['whatsapp'])) {
        throw new RuntimeException('Use WhatsApp digits with country code');
    }
    if (getenv('SHOW_SAMPLES') !== false) {
        $settings['show_samples'] = getenv('SHOW_SAMPLES') === '1';
    }
    return $settings;
}

function loadPackages(bool $showSamples): array {
    global $catalogSections, $categories, $airports;
    $allowed = [
        'group' => ['standard', ...array_column($catalogSections, 'group')],
        'category' => $categories,
        'airport' => [null, ...$airports],
        'hotel_stars' => [3, 4, 5],
        'party_size' => [null, ...range(2, 7)],
        'nights' => QUOTE_DAYS,
    ];

    $packages = [];
    $offers = [];
    $photos = [];
    foreach (readContent('packages') as $index => $item) {
        $id = $item['id'] ?? '';
        if (!is_string($id) || !preg_match('/^[a-z0-9][a-z0-9-]{0,70}$/D', $id) || isset($packages[$id])) {
            throw new RuntimeException("Invalid or duplicate package ID at index $index");
        }
        foreach ($allowed as $key => $values) {
            if (!in_array($item[$key] ?? null, $values, true)) {
                throw new RuntimeException("Invalid $key for $id");
            }
        }
        if (!is_bool($item['sample']) || !field($item, 'title') || !field($item, 'details')
            || !is_numeric($item['price']) || $item['price'] <= 0) {
            throw new RuntimeException("Check sample flag, title, details and price for $id");
        }
        validatePackageDetails($item, $id);
        if (!preg_match('/^[a-z0-9-]+$/D', $item['photo'])
            || !is_file(dirname(__DIR__).coverPath($item['photo']).'.webp')) {
            throw new RuntimeException("Missing or invalid package cover for $id");
        }
        if (!$item['sample']) {
            $dates = $item['departures'] ?? [];
            sort($dates);
            $signature = json_encode([
                $dates,
                $item['airport'] ?? null, $item['party_size'] ?? null, $item['month'] ?? null,
                $item['hotel_stars'], $item['makkah'], $item['madinah'],
                $item['stopover']['destination'] ?? null, $item['stopover']['nights'] ?? 0,
            ], JSON_THROW_ON_ERROR);
            if (isset($offers[$signature]) || isset($photos[$item['photo']])) {
                throw new RuntimeException("Duplicate itinerary or cover for $id");
            }
            $offers[$signature] = true;
            $photos[$item['photo']] = true;
        }
        $packages[$id] = $item;
    }
    return array_filter($packages, fn($item) => $showSamples || !$item['sample']);
}

function validatePackageDetails(array $item, string $id): void {
    $month = $item['month'] ?? null;
    if ($month !== null && !in_array($month, TRAVEL_MONTHS, true)) {
        throw new RuntimeException("Invalid travel month for $id");
    }
    $dates = $item['departures'] ?? [];
    if (!is_array($dates) || !array_is_list($dates)) {
        throw new RuntimeException("Invalid departure list for $id");
    }
    $seenDates = [];
    foreach ($dates as $date) {
        $day = is_string($date) ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        if (!$day || $day->format('Y-m-d') !== $date || isset($seenDates[$date])
            || ($month && $day->format('F') !== $month)) {
            throw new RuntimeException("Check departure dates for $id");
        }
        $seenDates[$date] = true;
    }
    $stopover = $item['stopover'] ?? null;
    if ($stopover !== null && ($item['group'] !== 'holiday' || !is_array($stopover)
        || !in_array($stopover['destination'] ?? null, HOLIDAY_STOPOVERS, true)
        || !is_int($stopover['nights'] ?? null) || $stopover['nights'] < 1)) {
        throw new RuntimeException("Invalid holiday stopover for $id");
    }
    if (!is_int($item['makkah']) || !is_int($item['madinah']) || min($item['makkah'], $item['madinah']) < 0
        || $item['makkah'] + $item['madinah'] + ($stopover['nights'] ?? 0) !== $item['nights']) {
        throw new RuntimeException("Invalid itinerary nights for $id");
    }
    $basis = $item['price_basis'] ?? null;
    if ($basis !== null && (!is_string($basis) || !isset(PACKAGE_PRICE_BASIS[$basis]))) {
        throw new RuntimeException("Invalid price basis for $id");
    }

    $hotels = $item['hotels'] ?? [];
    if (!is_array($hotels)) throw new RuntimeException("Invalid hotels for $id");
    foreach ($hotels as $city => $hotel) {
        if (!isset(PACKAGE_CITIES[$city]) || $item[$city] === 0
            || !is_array($hotel) || !in_array($hotel['stars'] ?? null, [3, 4, 5], true)
            || (isset($hotel['name']) && !field($hotel, 'name'))) {
            throw new RuntimeException("Invalid hotel for $city in $id");
        }
    }

    $inclusions = $item['inclusions'] ?? [];
    if (!is_array($inclusions) || !array_is_list($inclusions)) {
        throw new RuntimeException("Invalid inclusions for $id");
    }
    $seen = [];
    foreach ($inclusions as $key) {
        if (!is_string($key) || !isset(PACKAGE_INCLUSIONS[$key]) || isset($seen[$key])) {
            throw new RuntimeException("Unknown or duplicate inclusion for $id");
        }
        $seen[$key] = true;
    }
}

// Show one package from each group first, then fill remaining carousel spaces.
// Start each row with a mix of airport, seasonal, family and holiday offers.
function featuredPackages(array $inventory): array {
    $rows = [];
    foreach ([3, 4, 5] as $stars) {
        $matches = array_filter($inventory, fn($item) => $item['hotel_stars'] === $stars);
        if (!$matches) continue;
        $firstByGroup = [];
        foreach ($matches as $item) {
            $firstByGroup[$item['group']] ??= $item;
        }
        $featured = array_column($firstByGroup, null, 'id');
        $rows[$stars] = array_slice($featured + $matches, 0, 6);
    }
    return $rows;
}
