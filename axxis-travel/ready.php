<?php
require __DIR__.'/app/database.php';
require __DIR__.'/app/private-enquiry.php';
require __DIR__.'/app/request.php';
header('Cache-Control: no-store');
header('Content-Type: text/plain');
try {
    if ($upgraded && privateEnquiryKey() !== null && formHosts($cfg) && is_writable(session_save_path() ?: sys_get_temp_dir())) {
        query('SELECT p.id, l.ref FROM packages p, leads l LIMIT 0');
        if (!empty($cfg['notification_email'])) query('SELECT lead_id,available_at,sent_at,attempts FROM enquiry_outbox LIMIT 0');
        exit('ready');
    }
} catch (PDOException $e) {
    // No database details in responses.
}
http_response_code(503);
echo 'unavailable';
