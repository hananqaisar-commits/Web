<?php
// CLI only. A lease expires if the worker exits before acknowledging delivery.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__.'/database.php';

function claimNotification(): ?array {
    global $db;
    $db->beginTransaction();
    try {
        $job = query('SELECT q.lead_id, q.attempts, l.ref FROM enquiry_outbox q
            JOIN leads l ON l.id=q.lead_id
            WHERE q.sent_at IS NULL AND q.available_at <= CURRENT_TIMESTAMP AND q.attempts < 5
            ORDER BY q.available_at,q.lead_id LIMIT 1 FOR UPDATE SKIP LOCKED')->fetch();
        if ($job) {
            query('UPDATE enquiry_outbox SET attempts=attempts+1,
                available_at=DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 2 MINUTE) WHERE lead_id=?',[$job['lead_id']]);
        }
        $db->commit();
        return $job ?: null;
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function sendNotification(array $config, string $ref): bool {
    if (!preg_match('/^[a-f0-9]{20}$/D',$ref)) return false;
    $from = $config['mail_from'];
    $to = $config['notification_email'];
    $domain = substr(strrchr($from,'@'),1);
    $message = "From: Axxis Travel <$from>\r\nTo: <$to>\r\n"
        ."Subject: New Axxis Travel enquiry\r\nDate: ".gmdate(DATE_RFC2822)."\r\n"
        ."Message-ID: <enquiry-$ref@$domain>\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n"
        ."A new enquiry is available in the staff area. Reference $ref.\r\n";
    $stream = fopen('php://memory','r+');
    fwrite($stream,$message);
    rewind($stream);
    $client = curl_init($config['smtp_url']);
    curl_setopt_array($client, [
        CURLOPT_USERNAME=>$config['smtp_user'], CURLOPT_PASSWORD=>$config['smtp_password'],
        CURLOPT_USE_SSL=>CURLUSESSL_ALL, CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_MAIL_FROM=>'<'.$from.'>', CURLOPT_MAIL_RCPT=>['<'.$to.'>'],
        CURLOPT_UPLOAD=>true, CURLOPT_INFILE=>$stream, CURLOPT_INFILESIZE=>strlen($message),
        CURLOPT_CONNECTTIMEOUT=>5, CURLOPT_TIMEOUT=>25, CURLOPT_RETURNTRANSFER=>true,
    ]);
    $ok = curl_exec($client) !== false;
    if (!$ok) error_log('Staff notification transport failed, curl code '.curl_errno($client));
    fclose($stream);
    return $ok;
}

if (!$db || !extension_loaded('curl') ||
    !filter_var($cfg['notification_email'] ?? '',FILTER_VALIDATE_EMAIL) ||
    !filter_var($cfg['mail_from'] ?? '',FILTER_VALIDATE_EMAIL) ||
    !preg_match('~^smtps?://[a-zA-Z0-9.-]+(:[0-9]{1,5})?/?$~D',$cfg['smtp_url'] ?? '') ||
    empty($cfg['smtp_user']) || empty($cfg['smtp_password'])) {
    error_log('Check private SMTP settings, curl extension and database availability.');
    exit(1);
}

$once = in_array('--once',$argv,true);
do {
    $job = claimNotification();
    if (!$job) {
        if ($once) break;
        sleep(5);
        continue;
    }
    $attempt = 1 + $job['attempts'];
    $ok = sendNotification($cfg,$job['ref']);
    if ($ok) {
        query('UPDATE enquiry_outbox SET sent_at=CURRENT_TIMESTAMP WHERE lead_id=? AND attempts=?',
            [$job['lead_id'],$attempt]);
    } else {
        $delay = 60 * (2 ** ($attempt - 1));
        query('UPDATE enquiry_outbox SET available_at=DATE_ADD(CURRENT_TIMESTAMP, INTERVAL ? SECOND)
            WHERE lead_id=? AND attempts=?',[$delay,$job['lead_id'],$attempt]);
        if ($attempt >= 5) error_log('Staff notification retry limit reached. Review enquiry_outbox.');
        if ($once) exit(1);
    }
} while (!$once);
