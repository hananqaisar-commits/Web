<?php

function contactUrl(string $url): string {
    return filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https' ? $url : '';
}

function whatsappQueryPhone(string $query): string {
    parse_str($query, $values);
    return field($values, 'phone');
}

$contactMethods = [];
$phone = field($cfg, 'phone');
$dialNumber = preg_replace('/[^+0-9]/', '', $phone);
if (preg_match('/^\+?[0-9]{7,15}$/D', $dialNumber)) {
    $contactMethods['phone'] = ['Call us', $phone, 'tel:'.$dialNumber, field($cfg, 'office_hours')];
}
$whatsappNumber = preg_replace('/\D/', '', field($cfg, 'whatsapp'));
$whatsappUrl = contactUrl(field($cfg, 'whatsapp_url'));
$whatsappParts = $whatsappUrl !== '' ? parse_url($whatsappUrl) : [];
$whatsappHost = strtolower($whatsappParts['host'] ?? '');
$whatsappPath = $whatsappParts['path'] ?? '';
if (isset($whatsappParts['user']) || isset($whatsappParts['port']) ||
    !(($whatsappHost === 'wa.me' && preg_match('~^/(?:[1-9][0-9]{6,14}|message/[a-zA-Z0-9]+)/?$~D',$whatsappPath))
        || ($whatsappHost === 'api.whatsapp.com' && $whatsappPath === '/send'
            && preg_match('/^[1-9][0-9]{6,14}$/D',whatsappQueryPhone($whatsappParts['query'] ?? ''))))) {
    $whatsappUrl = '';
}
if ($whatsappUrl === '' && preg_match('/^[1-9][0-9]{6,14}$/D', $whatsappNumber)) {
    $whatsappUrl = 'https://wa.me/'.$whatsappNumber;
}
if ($whatsappUrl !== '') {
    $contactMethods['whatsapp'] = ['WhatsApp', 'Chat on WhatsApp', $whatsappUrl, ''];
}
$email = field($cfg, 'email');
if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $contactMethods['mail'] = ['Email us', $email, 'mailto:'.$email, ''];
}
$address = field($cfg, 'address');
$mapsUrl = contactUrl(field($cfg, 'maps_url'));
if ($address !== '' || $mapsUrl !== '') {
    $contactMethods['pin'] = ['Visit us', $address ?: 'Open in Maps', $mapsUrl, ''];
}

$faqUrl = contactUrl(field($cfg, 'faq_url'));
$privacyUrl = contactUrl(field($cfg, 'privacy_url')) ?: linkpage('Privacy Policy');
$termsUrl = contactUrl(field($cfg, 'terms_url')) ?: linkpage('Terms and Conditions');
$socialLinks = [];
foreach (($cfg['social_links'] ?? []) as $name => $url) {
    if (is_string($name) && trim($name) !== '' && is_string($url) && contactUrl(trim($url))) {
        $socialLinks[$name] = trim($url);
    }
}
