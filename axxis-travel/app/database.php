<?php
$path = getenv('UMRAH_CONFIG') ?: dirname(__DIR__).'/config.php';
$cfg = is_file($path) ? require $path : [];
$db = null;
$upgraded = false;
if (!empty($cfg['dsn'])) {
    try {
        $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 2,
        ]);
        // Existing installations can still receive quotes before the additive migration.
        $db->query('SELECT c.id, cl.lead_id, r.published_at, a.bucket
                    FROM customers c, customer_leads cl, reviews r, login_attempts a LIMIT 0');
        $upgraded = true;
    } catch (PDOException $error) {
        error_log('UmrahCare database or migration unavailable, SQLSTATE '.$error->getCode());
    }
}
function query(string $sql, array $params = []): PDOStatement {
    global $db;
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement;
}
