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
    // Optional staff notifications. Apply upgrade.sql before enabling.
    'notification_email' => '', // Private staff inbox. Blank disables queueing.
    'mail_from' => '', // Verified sender.
    'smtp_url' => '', // smtps://host:465 or smtp://host:587 with mandatory STARTTLS.
    'smtp_user' => '',
    'smtp_password' => '', // Keep in private runtime configuration only.
    'address' => '',
    'maps_url' => '',
    'office_hours' => '',
    'social_links' => [], // Platform name => official HTTPS URL.
    'faq_url' => '',
    'privacy_url' => '',
    'terms_url' => '',
    'timezone' => 'Europe/London',
    // Exact HTTPS hosts, lowercase, including non-standard ports. Required for forms.
    'allowed_hosts' => ['127.0.0.1:8443','127.0.0.1:9443'],
    // Set a random 32-byte key encoded as 64 hex characters in the private configuration.
    'personal_enquiry_key' => '',
    // Optional HTTPS destination for preview GETs. This origin is also allowed for forms.
    'personal_enquiry_https_origin' => '',
];
