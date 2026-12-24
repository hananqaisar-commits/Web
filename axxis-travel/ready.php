<?php
require __DIR__.'/app/database.php';
header('Cache-Control: no-store');
header('Content-Type: text/plain');
try {
    if ($upgraded && is_writable(session_save_path() ?: sys_get_temp_dir())) {
        query('SELECT p.id, l.ref FROM packages p, leads l LIMIT 0');
        exit('ready');
    }
} catch (PDOException $e) {
    // No database details in responses.
}
http_response_code(503);
echo 'unavailable';
