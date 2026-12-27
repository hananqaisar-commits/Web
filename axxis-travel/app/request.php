<?php

function rejectRequest(int $status, string $message): never {
    http_response_code($status);
    header('Cache-Control: private, no-store');
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

// Only a configured destination may receive an HTTP preview's GET redirect.
// A local PHP preview should stay on loopback when its TLS listener also serves the LAN.
function enquiryOrigin(array $config): string {
    $origin = $config['personal_enquiry_https_origin'] ?? '';
    if (!is_string($origin) || !preg_match('~^https://[a-z0-9.-]+(?::[0-9]{1,5})?$~iD', $origin)
        || !filter_var($origin, FILTER_VALIDATE_URL)) return '';
    $host = parse_url($origin, PHP_URL_HOST);
    $port = parse_url($origin, PHP_URL_PORT);
    if (PHP_SAPI === 'cli-server' && $port && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
        && ($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1'
        && preg_match('/^(localhost|127\.0\.0\.1)(?::[0-9]{1,5})?$/iD', $_SERVER['HTTP_HOST'] ?? '', $match)) {
        return 'https://'.strtolower($match[1]).':'.$port;
    }
    return strtolower($origin);
}

function formHosts(array $config): array {
    $allowed = $config['allowed_hosts'] ?? [];
    if (!is_array($allowed)) return [];
    $origin = enquiryOrigin($config);
    if ($origin !== '') $allowed[] = substr($origin, 8);
    return array_filter($allowed, static fn($host) => is_string($host)
        && preg_match('/^[a-z0-9.-]+(?::[0-9]{1,5})?$/D', $host));
}

function checkRequest(string $page, bool $secure, bool $formPage, array $config): void {
    $method = $_SERVER['REQUEST_METHOD'];
    $post = $method === 'POST';
    if (!in_array($method, ['GET','HEAD','POST'], true) || ($post && !$formPage)) {
        header('Allow: '.($formPage ? 'GET, HEAD, POST' : 'GET, HEAD'));
        rejectRequest(405, 'Method not allowed.');
    }
    if ($post && !$secure) rejectRequest(403, 'Please open the form over HTTPS.');
    if (!$formPage) return;
    foreach (['page','service','category','package'] as $key) {
        if (isset($_GET[$key]) && !is_string($_GET[$key])) rejectRequest(400, 'Invalid form address.');
    }

    if (!$secure) {
        $origin = enquiryOrigin($config);
        if ($origin === '' || $page === 'Admin') rejectRequest(403, 'Please open this page over HTTPS.');
        $params = [];
        if ($page === 'Get a Quote') {
            foreach (['service','package','category','airport','destination','adults','budget','date'] as $field) {
                if (get($field) !== '') $params[$field] = get($field);
            }
        }
        header('Location: '.$origin.'/'.linkpage($page,$params), true, 302);
        exit;
    }

    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    $allowed = formHosts($config);
    if (!$allowed) rejectRequest(503, 'Secure forms are temporarily unavailable.');
    if (!in_array($host, $allowed, true)) rejectRequest(403, 'Please use the official website.');
    if (!$post) return;

    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin'
        || (isset($_SERVER['HTTP_ORIGIN']) && strcasecmp($_SERVER['HTTP_ORIGIN'], 'https://'.$host) !== 0)) {
        rejectRequest(403, 'Please submit this form from the Axxis Travel website.');
    }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 131072) rejectRequest(413, 'Request too large.');
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/x-www-form-urlencoded') {
        rejectRequest(415, 'Unsupported form format.');
    }
    foreach ($_POST as $value) {
        if (!is_string($value) || str_contains($value, "\0") || !preg_match('//u', $value)) {
            rejectRequest(400, 'Invalid form data.');
        }
    }
}
