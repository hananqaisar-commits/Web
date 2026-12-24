<?php

$catalogSections = [
    'Umrah Packages' => ['Compare Umrah packages from UK airports by duration and budget.', null, null],
    'Umrah By Airport' => ['Choose the airport that works best for your journey.', null, 'airport'],
    'Ramadan Umrah Packages' => ['Explore stays planned around the different parts of Ramadan.', 'Ramadan', 'ramadan'],
    'Family Umrah Packages' => ['Compare itineraries for families travelling together.', 'Family', 'family'],
    'Umrah and Holiday' => ['Explore itineraries that combine Umrah with time in another destination.', 'Umrah and Holiday', 'holiday'],
];

$packagePhotos = [
    'kaaba-day'=>'Kaaba courtyard in daylight',
    'kaaba-evening'=>'Grand Mosque at blue hour',
    'kaaba-detail'=>'Kaaba architectural detail',
    'madinah-dawn'=>'Madinah at sunrise',
    'madinah-arches'=>'Madinah colonnades',
    'airport-dawn'=>'Airport at dawn',
    'courtyard'=>'Madinah courtyard canopies',
    'tower'=>'Makkah clock tower',
    'hotels'=>'Hotel district',
];

function partyLabel(int $size): string {
    return $size === 2 ? 'Couple' : $size.' people';
}

function demoPackages(): array {
    global $cfg, $airports;
    if (!($cfg['demo_packages'] ?? (PHP_SAPI === 'cli-server'))) return [];

    static $packages;
    if ($packages !== null) return $packages;

    $groups = [
        'airport'=>[20, 629, 'Economy', ['Economy Umrah','Classic Umrah','Comfort Umrah','Premium Umrah'], ''],
        'ramadan'=>[16, 849, 'Ramadan', ['Early Ramadan','Mid-Ramadan','Last Ten Nights','Ramadan and Eid'], ''],
        'family'=>[22, 799, 'Family', ['Family Essentials','Family Comfort','Family Extended Stay','Family Twin City'], ''],
        'holiday'=>[19, 1029, 'Umrah and Holiday', ['Istanbul','Dubai','Doha','Amman','Cairo'], 'Umrah and '],
    ];

    $photos = [
        'airport'=>['kaaba-day','airport-dawn','kaaba-detail','tower','kaaba-evening','madinah-arches','madinah-dawn','courtyard'],
        'ramadan'=>['kaaba-evening','kaaba-detail','madinah-dawn','kaaba-day','madinah-arches'],
        'family'=>['madinah-dawn','courtyard','kaaba-day','madinah-arches','kaaba-detail','hotels'],
        'holiday'=>['airport-dawn','hotels','madinah-arches','kaaba-evening','madinah-dawn'],
    ];
    $packages = [];
    $sampleIndex = 0;
    foreach ($groups as $group => [$count,$basePrice,$category,$variants,$prefix]) {
        for ($i = 0; $i < $count; $i++) {
            $airport = $airports[$i % count($airports)];
            $hotelStars = 3 + ($sampleIndex % 3);
            $nights = [7,10,14][intdiv($sampleIndex,3) % 3];
            $partySize = 2 + (intdiv($sampleIndex,9) % 6);
            $sampleIndex++;
            $variantIndex = ($i + intdiv($i,count($airports))) % count($variants);
            $variant = $variants[$variantIndex];
            $title = $prefix.$variant.' · '.$airport;
            $id = 'sample-'.$group.'-'.($i + 1);
            $makkah = (int)ceil($nights / 2);
            $madinah = $nights - $makkah;
            $details = "Sample split of the Umrah stay: $makkah nights in Makkah and $madinah in Madinah.";
            if ($group === 'holiday') $details .= " This sample includes a suggested stop in $variant after Umrah. Holiday dates and costs are separate.";
            $packages[$id] = [
                'id'=>$id,
                'title'=>$title,
                'category'=>$group === 'airport' && $variantIndex !== 0 ? $hotelStars.'-Star' : $category,
                'hotel_stars'=>$hotelStars,
                'party_size'=>$partySize,
                'photo'=>$photos[$group][$i % count($photos[$group])],
                'airport'=>$airport,
                'price'=>$basePrice + ($i * 24) + ($nights - 7) * 35,
                'nights'=>$nights,
                'makkah'=>$makkah,
                'madinah'=>$madinah,
                'details'=>$details,
                'sample'=>true,
                'group'=>$group,
            ];
        }
    }
    return $packages;
}

function livePackageSelect(bool $details = false): string {
    global $packageOptionsAvailable;
    $categoryStars = "CASE WHEN p.category IN ('3-Star','4-Star','5-Star') THEN CAST(LEFT(p.category,1) AS UNSIGNED) END";
    $columns = $packageOptionsAvailable
        ? "COALESCE(o.hotel_stars,$categoryStars) AS hotel_stars, o.hotel_stars AS configured_stars, o.party_size, o.photo"
        : "$categoryStars AS hotel_stars, NULL AS configured_stars, NULL AS party_size, NULL AS photo";
    return 'SELECT p.id,p.title,p.category,p.airport,p.price,p.nights,'.($details ? 'p.details,' : '').$columns
        .' FROM packages p'.($packageOptionsAvailable ? ' LEFT JOIN package_options o ON o.package_id = p.id' : '');
}

function livePackages(array $filters = [], ?int $limit = null): array {
    $conditions = [
        'q'=>'LOCATE(LOWER(?),LOWER(title)) > 0',
        'airport'=>'airport = ?', 'category'=>'category = ?',
        'min_price'=>'price >= ?', 'budget'=>'price <= ?',
        'stars'=>'hotel_stars = ?', 'nights'=>'nights = ?', 'party'=>'party_size = ?',
    ];
    $where = [];
    $params = [];
    foreach ($conditions as $key => $condition) {
        if (!isset($filters[$key])) continue;
        $where[] = $condition;
        $params[] = $filters[$key];
    }
    return query('SELECT * FROM ('.livePackageSelect().') AS catalog'
        .($where ? ' WHERE '.implode(' AND ', $where) : '').' ORDER BY id DESC'
        .($limit === null ? '' : ' LIMIT '.$limit), $params)->fetchAll();
}

function findPackage(string $id): ?array {
    global $db;
    if (str_starts_with($id,'sample-')) return demoPackages()[$id] ?? null;
    if (!$db || !ctype_digit($id)) return null;
    return query(livePackageSelect(true).' WHERE p.id=?',[$id])->fetch() ?: null;
}

function packageMatches(array $package, array $filters, ?string $demoGroup): bool {
    return ($demoGroup === null || $package['group'] === $demoGroup)
        && (!isset($filters['q']) || preg_match('/'.preg_quote($filters['q'],'/').'/iu', $package['title']))
        && (!isset($filters['airport']) || $package['airport'] === $filters['airport'])
        && (!isset($filters['category']) || $package['category'] === $filters['category'])
        && (!isset($filters['min_price']) || $package['price'] >= (float)$filters['min_price'])
        && (!isset($filters['budget']) || $package['price'] <= (float)$filters['budget'])
        && (!isset($filters['stars']) || $package['hotel_stars'] === $filters['stars'])
        && (!isset($filters['nights']) || $package['nights'] === $filters['nights'])
        && (!isset($filters['party']) || $package['party_size'] === $filters['party']);
}
