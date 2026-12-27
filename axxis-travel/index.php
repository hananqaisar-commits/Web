<?php
// The existing LAN preview router accepts only "/" and "/assets/*".
// Serve the same generated pages as production, with a query parameter for nested routes.
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    http_response_code(404);
    exit;
}

$view = $_GET['view'] ?? '';
if (!is_string($view) || !preg_match('~^(?:[a-z0-9-]+/)*$~D', $view)) {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__).'/dist/';
$file = $root.$view.'index.html';
if (!is_file($file)) {
    http_response_code(404);
    $file = $root.'404.html';
}
if (!is_file($file)) exit('Run php build.php before previewing.');

$html = file_get_contents($file);
$html = preg_replace_callback('~href="/((?:[a-z0-9-]+/)+)([?#"])~', static function ($match) {
    $separator = $match[2] === '?' ? '&amp;' : $match[2];
    return 'href="/?view='.$match[1].$separator;
}, $html);
// A GET form needs its route in a hidden field, as the browser replaces the query string.
echo preg_replace(
    '~(<form\b[^>]*method="get"[^>]*action=")/((?:[a-z0-9-]+/)+)("[^>]*>)~',
    '$1/$3<input type="hidden" name="view" value="$2">',
    $html
);
