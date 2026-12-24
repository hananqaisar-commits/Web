<?php
// Use UMRAH_CONFIG to keep the real configuration outside the web root.
return [
    'dsn' => 'mysql:host=localhost;dbname=YOUR_DATABASE;charset=utf8mb4',
    'user' => 'YOUR_DATABASE_USER',
    'password' => 'YOUR_DATABASE_PASSWORD',
    'admin_hash' => 'REPLACE_WITH_PASSWORD_HASH',
    'demo_packages' => false, // Set true to preview the labelled sample catalog.
    'whatsapp_url' => '', // Official https://wa.me/ or https://api.whatsapp.com/send link.
    'whatsapp' => '', // Alternatively, an international number with country code.
    'phone' => '',
    'email' => '',
    'address' => '',
    'maps_url' => '',
    'office_hours' => '',
    'social_links' => [], // Platform name => official HTTPS URL.
    'faq_url' => '',
    'privacy_url' => '',
    'terms_url' => '',
    'timezone' => 'Europe/London',
    'secure_cookies' => true, // Set false only for local HTTP development.
];
