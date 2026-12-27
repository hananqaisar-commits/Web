<?php

$pages = [
    'Home', ...array_keys($catalogSections), ...array_keys($travelServices),
    'Flights', 'Transportation', 'Other Travel Services', 'About Us',
    'Blogs & Umrah Guide', 'Contact Us', 'Get a Quote', 'B2B Travel Agents',
];
$policies = [
    'Privacy Policy', 'Terms and Conditions', 'Booking Conditions',
    'Cancellation and Refund Policy', 'Cookie Policy', 'Complaints Policy',
];

function slug(string $name): string {
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
}

// Templates and the build use the same route definitions.
function linkpage(string $name, array $params = []): string {
    $path = match ($name) {
        'Home' => '/',
        'Package' => '/package/'.$params['id'].'/',
        'Get a Quote' => match (true) {
            isset($params['package']) => '/package/'.$params['package'].'/quote/',
            isset($params['service']) => '/get-a-quote/'.slug($params['service']).'/',
            default => '/get-a-quote/',
        },
        'Not found' => '/404.html',
        default => '/'.slug($name).'/',
    };

    unset($params['id'], $params['service'], $params['package']);
    return $params ? $path.'?'.http_build_query($params) : $path;
}

function quoteUrl(array $params = []): string {
    return linkpage('Get a Quote', $params).(isset($params['service']) ? '#personal-enquiry' : '#quote-form');
}

function siteRoutes(array $inventory): Generator {
    global $pages, $policies, $travelServices;

    foreach ([...$pages, ...$policies, 'Not found'] as $name) {
        yield linkpage($name) => ['page' => $name];
    }
    foreach (array_keys($travelServices) as $service) {
        yield linkpage('Get a Quote', ['service' => $service]) => [
            'page' => 'Get a Quote', 'service' => $service,
        ];
    }
    foreach ($inventory as $item) {
        yield linkpage('Package', ['id' => $item['id']]) => ['page' => 'Package', 'package' => $item];
        yield linkpage('Get a Quote', ['package' => $item['id']]) => ['page' => 'Get a Quote', 'package' => $item];
    }
}
