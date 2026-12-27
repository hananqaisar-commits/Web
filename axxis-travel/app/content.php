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
    if ($settings['email'] !== '' && !filter_var($settings['email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Invalid public email');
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
        'group' => array_column($catalogSections, 'group'),
        'category' => $categories,
        'airport' => $airports,
        'hotel_stars' => [3, 4, 5],
        'party_size' => range(2, 7),
        'nights' => [7, 10, 14],
    ];

    $packages = [];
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
        if (!is_int($item['makkah']) || !is_int($item['madinah']) || min($item['makkah'], $item['madinah']) < 0
            || $item['makkah'] + $item['madinah'] !== $item['nights']) {
            throw new RuntimeException("Check Makkah and Madinah nights for $id");
        }
        if (!preg_match('/^[a-z0-9-]+$/D', $item['photo'])
            || !is_file(dirname(__DIR__).coverPath($item['photo']).'.webp')) {
            throw new RuntimeException("Missing or invalid package cover for $id");
        }
        $packages[$id] = $item;
    }
    return array_filter($packages, fn($item) => $showSamples || !$item['sample']);
}

// Show one package from each group first, then fill remaining carousel spaces.
function featuredPackages(array $inventory): array {
    $firstByGroup = [];
    foreach ($inventory as $item) {
        $firstByGroup[$item['group']] ??= $item;
    }
    $featured = array_column($firstByGroup, null, 'id');
    return array_slice($featured + $inventory, 0, 4);
}
