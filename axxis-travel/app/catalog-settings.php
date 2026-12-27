<?php

$catalogSections = [
    'Umrah Packages' => [
        'description' => 'Compare Umrah packages from UK airports by duration and budget.',
        'icon' => 'pin',
    ],
    'Umrah By Airport' => [
        'description' => 'Choose the airport that works best for your journey.',
        'icon' => 'plane',
        'group' => 'airport',
    ],
    'Ramadan Umrah Packages' => [
        'description' => 'Explore stays planned around the different parts of Ramadan.',
        'icon' => 'date',
        'group' => 'ramadan',
        'category' => 'Ramadan',
    ],
    'Family Umrah Packages' => [
        'description' => 'Compare itineraries for families travelling together.',
        'icon' => 'people',
        'group' => 'family',
        'category' => 'Family',
    ],
    'Umrah and Holiday' => [
        'description' => 'Explore itineraries that combine Umrah with time in another destination.',
        'icon' => 'house',
        'group' => 'holiday',
        'category' => 'Umrah and Holiday',
    ],
];

$categories = [
    '3-Star', '4-Star', '5-Star', 'Economy', 'Luxury', 'Family', 'Group', 'Ramadan',
    'Umrah and Holiday', 'December', 'Easter', 'School Holiday', 'Last-Minute', 'Tailor-Made',
];
$airports = ['London Heathrow', 'London Gatwick', 'Manchester', 'Birmingham', 'Edinburgh', 'Glasgow'];
$destinations = ['Makkah', 'Madinah', 'Makkah & Madinah'];
$choices = [
    'hotel' => ['3-Star', '4-Star', '5-Star'],
    'room' => ['Double', 'Triple', 'Quad', 'Single'],
    'visa' => ['Required', 'Not required'],
    'transport' => ['Required', 'Not required'],
];
