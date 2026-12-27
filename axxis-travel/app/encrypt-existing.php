<?php
// Operator-only, after a tested backup. Never run automatically on a web request.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!in_array(array_slice($argv,1), [[], ['--apply']], true)) {
    fwrite(STDERR, "Usage: php encrypt-existing.php [--apply]\n");
    exit(2);
}
require __DIR__.'/database.php';
require __DIR__.'/private-enquiry.php';

$key = privateEnquiryKey();
if (!$db || !$upgraded || $key === null) {
    fwrite(STDERR, "Check the private configuration, encryption key and database.\n");
    exit(1);
}
$apply = isset($argv[1]);
$count = 0;
$last = 0;
try {
    // A single transaction keeps the operation reversible until all records verify.
    if ($apply) {
        $engine = query("SELECT ENGINE FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='leads'")->fetchColumn();
        if ($engine !== 'InnoDB') throw new RuntimeException();
        $db->beginTransaction();
    }
    do {
        $rows = query('SELECT id,ref,name,email,phone,details FROM leads WHERE id>? ORDER BY id LIMIT 100'
            .($apply ? ' FOR UPDATE' : ''), [$last])->fetchAll();
        foreach ($rows as $row) {
            $last = $row['id'];
            $raw = (string)$row['details'];
            if (str_starts_with($raw, 'private:')) {
                // Stop on an unknown version, damaged record or mismatched key.
                if (decryptPrivateEnquiry($raw, $row['ref']) === null) throw new RuntimeException();
                continue;
            }
            $count++;
            if (!$apply) continue;
            $details = json_decode($raw, true);
            $payload = ['name'=>$row['name'], 'email'=>$row['email'], 'phone'=>$row['phone'],
                'details'=>is_array($details) ? $details : ['Details'=>$raw]];
            $sealed = encryptPrivateEnquiry($payload, $row['ref'], $key);
            if (strlen($sealed) > 65535 || decryptPrivateEnquiry($sealed, $row['ref']) !== $payload) {
                throw new RuntimeException();
            }
            query("UPDATE leads SET name='',email='',phone='',details=? WHERE id=?", [$sealed,$last]);
        }
    } while (count($rows) === 100);
    if ($apply) $db->commit();
    echo ($apply ? 'Encrypted' : 'Pending'), ' enquiries: ', $count, PHP_EOL;
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR, "Migration stopped. Verify the key, stored records and database before retrying.\n");
    exit(1);
}
