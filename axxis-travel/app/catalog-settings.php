<?php

const PACKAGE_CITIES = ['makkah' => 'Makkah', 'madinah' => 'Madinah'];
const TRAVEL_MONTHS = [
    'January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December',
];
const HOLIDAY_STOPOVERS = ['Dubai', 'Bali', 'Bangkok', 'Doha', 'Istanbul', 'Cairo'];
const QUOTE_DAYS = [7, 10, 14];
const COMPANY_REGISTER_URL = 'https://find-and-update.company-information.service.gov.uk/company/17582867';
const PACKAGE_INCLUSIONS = [
    'document_guide' => 'Document guidance',
    'arabian_meals' => 'Arabian meals included',
    'transport' => 'Transport included',
    'visa' => 'Visa included',
    'return_flights' => 'Return flights included',
];
const PACKAGE_PRICE_BASIS = [
    'per_person' => 'per person',
    'per_package' => 'per package',
];

$catalogSections = [
    'Umrah Packages' => [
        'description' => 'Compare 3, 4 and 5-star Umrah packages from UK airports. Check prices, nights in Makkah and Madinah, and what each package includes.',
        'icon' => 'pin',
    ],
    'Umrah By Airport' => [
        'description' => 'Compare Umrah packages from London, Birmingham, Manchester and Edinburgh. Choose a UK departure airport and check prices for your travel dates.',
        'icon' => 'plane',
        'group' => 'airport',
    ],
    'Ramadan Umrah Packages' => [
        'description' => 'Compare 3, 4 and 5-star Ramadan Umrah packages from the UK. Choose 7, 10 or 14 nights in Makkah and Madinah with return flights, visa and transport included.',
        'icon' => 'date',
        'group' => 'ramadan',
        'category' => 'Ramadan',
    ],
    'Family Umrah Packages' => [
        'description' => 'Compare UK Umrah packages for couples, families and groups. Choose your party size, hotel category and stay length in Makkah and Madinah.',
        'icon' => 'people',
        'group' => 'family',
        'category' => 'Family',
    ],
    'Umrah and Holiday' => [
        'description' => 'Combine Umrah with a holiday in Dubai, Istanbul, Cairo or another destination. Compare prices and see how many nights you spend in each city.',
        'icon' => 'house',
        'group' => 'holiday',
        'category' => 'Umrah and Holiday',
    ],
];

$categories = [
    '3-Star', '4-Star', '5-Star', 'Economy', 'Luxury', 'Family', 'Group', 'Ramadan',
    'Umrah and Holiday', 'December', 'Easter', 'School Holiday', 'Last-Minute', 'Tailor-Made',
];
$airports = ['London', 'London Heathrow', 'London Gatwick', 'Manchester', 'Birmingham', 'Edinburgh', 'Glasgow'];
$destinations = ['Jeddah', 'Madina', 'Riyadh', 'Dammam'];
$choices = [
    'hotel' => ['3-Star', '4-Star', '5-Star'],
    'room' => ['Double', 'Triple', 'Quad', 'Single'],
    'visa' => ['Required', 'Not required'],
    'transport' => ['Required', 'Not required'],
];
