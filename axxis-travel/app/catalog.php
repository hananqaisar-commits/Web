<?php

$catalogSections = [
    'Umrah Packages' => ['Compare Umrah packages from UK airports by duration and budget.', null, null],
    'Umrah By Airport' => ['Choose the airport that works best for your journey.', null, 'airport'],
    'Ramadan Umrah Packages' => ['Explore stays planned around the different parts of Ramadan.', 'Ramadan', 'ramadan'],
    'Family Umrah Packages' => ['Compare itineraries for families travelling together.', 'Family', 'family'],
    'Umrah and Holiday' => ['Explore itineraries that combine Umrah with time in another destination.', 'Umrah and Holiday', 'holiday'],
];

function demoPackages(): array {
    global $cfg, $airports;
    if (!($cfg['demo_packages'] ?? (PHP_SAPI === 'cli-server'))) return [];

    static $packages;
    if ($packages !== null) return $packages;

    $groups = [
        'airport'=>[20, 629, ['Economy','3-Star','4-Star','5-Star'], ['Economy Umrah','Classic Umrah','Comfort Umrah','Premium Umrah'], ''],
        'ramadan'=>[16, 849, ['Ramadan'], ['Early Ramadan','Mid-Ramadan','Last Ten Nights','Ramadan and Eid'], ''],
        'family'=>[22, 799, ['Family'], ['Family Essentials','Family Comfort','Family Extended Stay','Family Twin City'], ''],
        'holiday'=>[19, 1029, ['Umrah and Holiday'], ['Istanbul','Dubai','Doha','Amman','Cairo'], 'Umrah and '],
    ];

    $packages = [];
    foreach ($groups as $group => [$count,$basePrice,$categories,$variants,$prefix]) {
        for ($i = 0; $i < $count; $i++) {
            $airport = $airports[$i % count($airports)];
            $nights = [7,10,12,14][intdiv($i,count($airports))];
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
                'category'=>$categories[$variantIndex % count($categories)],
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

function findPackage(string $id): ?array {
    global $db;
    if (str_starts_with($id,'sample-')) return demoPackages()[$id] ?? null;
    if (!$db || !ctype_digit($id)) return null;
    return query('SELECT * FROM packages WHERE id=?',[$id])->fetch() ?: null;
}

function packageMatches(array $package, array $filters, ?string $demoGroup): bool {
    return ($demoGroup === null || $package['group'] === $demoGroup)
        && (!isset($filters['airport']) || $package['airport'] === $filters['airport'])
        && (!isset($filters['category']) || $package['category'] === $filters['category'])
        && (!isset($filters['budget']) || $package['price'] <= (float)$filters['budget']);
}
