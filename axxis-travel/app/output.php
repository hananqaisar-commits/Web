<?php

const OUTPUT_DIR = __DIR__.'/../../dist';

function publish(string $path, string $contents): void {
    $file = OUTPUT_DIR.$path;
    if (!is_dir(dirname($file))) mkdir(dirname($file), 0755, true);
    file_put_contents($file, $contents);
}

// Only clear a generated directory owned by this build.
function prepareOutput(): void {
    if (is_link(OUTPUT_DIR)) throw new RuntimeException('Refusing symlink output');
    if (is_dir(OUTPUT_DIR)) {
        $headers = OUTPUT_DIR.'/_headers';
        if (!is_file(OUTPUT_DIR.'/_routes.json') || !is_file($headers)
            || !str_starts_with(file_get_contents($headers), '# Axxis Travel static build')) {
            throw new RuntimeException('Unexpected existing dist directory');
        }
        $files = new RecursiveDirectoryIterator(OUTPUT_DIR, FilesystemIterator::SKIP_DOTS);
        foreach (new RecursiveIteratorIterator($files, RecursiveIteratorIterator::CHILD_FIRST) as $entry) {
            if ($entry->isLink() || !$entry->isDir()) unlink($entry->getPathname());
            else rmdir($entry->getPathname());
        }
    }
    publish('/_headers', file_get_contents(dirname(__DIR__, 2).'/deploy/headers'));
    publish('/_routes.json', json_encode(['version' => 1, 'include' => ['/api/enquiry', '/api/chat'], 'exclude' => []]));
}

// Only public, published fields. Build from the same inventory and URLs as the cards.
function publishTravelGuide(array $inventory, array $services, array $airports): string {
    $offers = [];
    foreach ($inventory as $item) {
        if ($item['sample']) continue;
        $fields = ['id', 'title', 'airport', 'month', 'nights', 'hotel_stars', 'party_size',
            'makkah', 'madinah', 'stopover', 'group', 'price', 'departures'];
        $offers[] = array_intersect_key($item, array_flip($fields)) + [
            'url' => linkpage('Package', ['id' => $item['id']]),
            'priceLabel' => packagePrice($item),
            'image' => coverPath($item['photo']).'.webp',
            'included' => array_map(fn($key) => PACKAGE_INCLUSIONS[$key], $item['inclusions'] ?? []),
        ];
    }
    $topics = [];
    foreach ($services as $name => $service) {
        $topics[$service['hero']] = [
            'title' => $name, 'url' => linkpage($name), 'intro' => $service['intro'],
            'items' => array_column($service['items'], 'title'),
        ];
    }
    $data = json_encode([
        'offers' => $offers, 'services' => $topics, 'airports' => $airports,
        'months' => TRAVEL_MONTHS, 'stopovers' => HOLIDAY_STOPOVERS,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $path = '/assets/travel-guide.json';
    publish($path, $data);
    return $path.'?v='.substr(hash('sha256', $data), 0, 12);
}
