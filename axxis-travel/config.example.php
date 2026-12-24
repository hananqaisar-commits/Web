<?php
// Use UMRAH_CONFIG to keep the real configuration outside the web root.
return [
    'dsn' => 'mysql:host=localhost;dbname=YOUR_DATABASE;charset=utf8mb4',
    'user' => 'YOUR_DATABASE_USER',
    'password' => 'YOUR_DATABASE_PASSWORD',
    'admin_hash' => 'REPLACE_WITH_PASSWORD_HASH',
    'whatsapp' => '',
    'timezone' => 'Europe/London',
    'secure_cookies' => true, // Set false only for local HTTP development.
];
