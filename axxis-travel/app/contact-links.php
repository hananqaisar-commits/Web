<?php

function contactUrl(string $url): string {
    return filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https' ? $url : '';
}

function whatsappLink(string $url, string $number): string {
    if (preg_match('~^https://wa\.me/(?:[1-9][0-9]{6,14}|message/[a-zA-Z0-9]+)/?(?:\?.*)?$~D', $url)) {
        return explode('?', $url, 2)[0];
    }
    if (str_starts_with($url, 'https://api.whatsapp.com/send?')) {
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $phone = field($params, 'phone');
        if (preg_match('/^[1-9][0-9]{6,14}$/D', $phone)) $number = $phone;
    }
    return $number === '' ? '' : 'https://wa.me/'.$number;
}

$contactMethods = [];
$phone = field($cfg, 'phone');
$dialNumber = preg_replace('/[^+0-9]/', '', $phone);
if (preg_match('/^\+?[0-9]{7,15}$/D', $dialNumber)) {
    $contactMethods['phone'] = ['Call us', $phone, 'tel:'.$dialNumber, field($cfg, 'office_hours')];
}

$whatsappUrl = whatsappLink(field($cfg, 'whatsapp_url'), $cfg['whatsapp']);
if ($whatsappUrl !== '') {
    $contactMethods['whatsapp'] = ['WhatsApp', 'Chat on WhatsApp', $whatsappUrl, ''];
}
$email = field($cfg, 'email');
if ($email !== '') {
    $contactMethods['mail'] = ['Email us', $email, linkpage('Contact Us').'#contact-message', ''];
}
$supportEmail = field($cfg, 'support_email');
$address = field($cfg, 'address');
$mapsUrl = contactUrl(field($cfg, 'maps_url'));
if ($address !== '' || $mapsUrl !== '') {
    $contactMethods['pin'] = ['Visit us', $address ?: 'Open in Maps', $mapsUrl, ''];
}

$privacyUrl = contactUrl(field($cfg, 'privacy_url')) ?: linkpage('Privacy Policy');
$termsUrl = contactUrl(field($cfg, 'terms_url')) ?: linkpage('Terms and Conditions');
$socialLinks = [];
foreach (($cfg['social_links'] ?? []) as $name => $url) {
    if (is_string($name) && trim($name) !== '' && is_string($url) && contactUrl(trim($url))) {
        $host = strtolower(parse_url(trim($url), PHP_URL_HOST) ?? '');
        if (strcasecmp(trim($name), 'TikTok') === 0 || $host === 'tiktok.com' || str_ends_with($host, '.tiktok.com')) continue;
        $socialLinks[$name] = trim($url);
    }
}
