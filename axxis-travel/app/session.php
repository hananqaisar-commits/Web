<?php

const SESSION_IDLE_SECONDS = 1800;
const SESSION_MAX_SECONDS = 28800;

function startSiteSession(): void {
    if (!session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_lifetime' => 0,
        'cookie_path' => '/',
        'cookie_domain' => '',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => true,
        'gc_maxlifetime' => SESSION_IDLE_SECONDS,
    ])) rejectRequest(503, 'Session unavailable. Please try again later.');

    $now = time();
    if ($now - ($_SESSION['started_at'] ?? $now) >= SESSION_MAX_SECONDS ||
        $now - ($_SESSION['last_seen'] ?? $now) >= SESSION_IDLE_SECONDS) {
        session_regenerate_id(true);
        $_SESSION = [];
    }
    $_SESSION['started_at'] ??= $now;
    $_SESSION['last_seen'] = $now;
    $_SESSION['enquiry_secret'] ??= bin2hex(random_bytes(32));
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
