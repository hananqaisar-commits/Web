<?php
// Public errors must never include a PHP trace, database credentials or form data.
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('zend.exception_ignore_args', '1');
    set_exception_handler(static function (Throwable $error): void {
        error_log('Axxis Travel unavailable, '.get_class($error).' code '.$error->getCode());
        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
            http_response_code(503);
        }
        echo 'Service temporarily unavailable. Please try again later.';
    });
}
$path = getenv('UMRAH_CONFIG') ?: dirname(__DIR__).'/config.php';
$cfg = is_file($path) ? require $path : [];
$db = null;
$upgraded = false;
$packageOptionsAvailable = false;
if (!empty($cfg['dsn'])) {
    try {
        $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 2,
            // One persistent connection per Apache prefork worker and DSN.
            PDO::ATTR_PERSISTENT => PHP_SAPI === 'apache2handler'
                && ($cfg['persistent_connections'] ?? (getenv('UMRAH_DB_POOL') === '1')),
        ]);
        // Forms require the shared rate-limit table before accepting data.
        $db->query('SELECT r.published_at, a.bucket FROM reviews r, login_attempts a LIMIT 0');
        $upgraded = true;
    } catch (PDOException $error) {
        error_log('Axxis Travel database or migration unavailable, SQLSTATE '.$error->getCode());
    }
}
if ($db) {
    try {
        $db->query('SELECT package_id,hotel_stars,party_size,photo FROM package_options LIMIT 0');
        $packageOptionsAvailable = true;
    } catch (PDOException $error) {
        // An existing catalog can still be used before the additive migration.
        if (($error->errorInfo[0] ?? '') !== '42S02') {
            error_log('Axxis Travel package options unavailable, SQLSTATE '.$error->getCode());
        }
    }
}
function query(string $sql, array $params = []): PDOStatement {
    global $db;
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement;
}
