<?php
// Use as the PHP development server router. Never expose SQL, config or included PHP files.
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$root = realpath(__DIR__.'/../axxis-travel');
header('X-Robots-Tag: noindex');
if ($path === '/' || $path === '/index.php') {
    require $root.'/index.php';
    return true;
}
if ($path === '/ready.php') {
    require $root.'/ready.php';
    return true;
}
if (preg_match('~^/assets/[a-zA-Z0-9_./-]+\.(?:css|js|woff2|svg|webp|jpe?g|png)$~D', $path)
    && !str_contains($path, '..') && str_starts_with((string)realpath($root.$path), $root.'/assets/')) {
    return false;
}
http_response_code(404);
exit('Not found');
