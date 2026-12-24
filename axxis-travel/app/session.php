<?php

const SESSION_IDLE_SECONDS = 1800;
const SESSION_MAX_SECONDS = 28800;

function startSiteSession(bool $secure): void {
    session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_lifetime' => 0,
        'cookie_path' => '/',
        'cookie_domain' => '',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => $secure,
        'gc_maxlifetime' => SESSION_IDLE_SECONDS,
    ]);

    $now = time();
    if ($now - ($_SESSION['started_at'] ?? $now) >= SESSION_MAX_SECONDS ||
        $now - ($_SESSION['last_seen'] ?? $now) >= SESSION_IDLE_SECONDS) {
        session_regenerate_id(true);
        $_SESSION = [];
    }
    $_SESSION['started_at'] ??= $now;
    $_SESSION['last_seen'] = $now;
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function hasSamePostOrigin(bool $secure): bool {
    // Some HTTP clients omit Origin. Those requests still need the session's CSRF token.
    if (!isset($_SERVER['HTTP_ORIGIN'])) return true;
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $expected = ($secure ? 'https://' : 'http://').$host;
    return $host !== '' && strcasecmp($_SERVER['HTTP_ORIGIN'],$expected) === 0;
}
