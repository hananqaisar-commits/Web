<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status): never
{
    http_response_code($status);
    echo $status === 202 ? '{"accepted":true}' : '{"accepted":false}';
    exit;
}

function validEnquiry(array $data): bool
{
    $common = [
        'topic' => 32, 'name' => 150, 'email' => 254, 'phone' => 40,
        'message' => 2000, 'consent' => 1, 'itinerary' => 180, 'company_website' => 100,
    ];
    $travel = ['airport' => 100, 'destination' => 120, 'adults' => 2, 'children' => 2, 'budget' => 11, 'hotel' => 16];
    $topic = $data['topic'] ?? null;
    $fields = match ($topic) {
        'Contact Us', 'Booking Support' => $common,
        'Airport Quote' => $common + ['airport' => 100, 'month' => 9, 'days' => 2, 'persons' => 2],
        'Umrah', 'B2B Travel Agents' => $common + $travel + [
            'package' => 71, 'category' => 60, 'date' => 10, 'infants' => 2, 'makkah' => 2,
            'madinah' => 2, 'room' => 20, 'visa' => 20, 'transport' => 20,
        ],
        'International Tours', 'Visa Assistance', 'Hotels' => $common + $travel + [
            'country' => 80, 'dates' => 120, 'services' => 180, 'reply' => 12,
        ],
        default => [],
    };
    foreach ($data as $key => $value) {
        if (!isset($fields[$key]) || !is_string($value) || preg_match_all('/./us', $value) > $fields[$key]
            || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value)
            || ($key !== 'message' && strpbrk($value, "\r\n") !== false)) {
            return false;
        }
    }
    if (!$fields || ($data['company_website'] ?? '') !== '' || ($data['consent'] ?? '') !== '1'
        || trim($data['name'] ?? '') === '' || !filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $phone = $data['phone'] ?? '';
    if ($phone !== '' && !preg_match('/^[+0-9 ().-]{6,40}$/D', $phone)) return false;
    if ($topic === 'Contact Us' || $topic === 'Booking Support') {
        return trim($data['message'] ?? '') !== '';
    }
    if ($topic === 'Airport Quote') {
        $months = ['January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'];
        return $phone !== '' && trim($data['airport'] ?? '') !== ''
            && in_array($data['month'] ?? '', $months, true)
            && in_array($data['days'] ?? '', ['7', '10', '14'], true)
            && preg_match('/^(?:[1-9]|1[0-9]|20)$/D', $data['persons'] ?? '') === 1;
    }
    if ($phone === '' || trim($data['destination'] ?? '') === ''
        || !preg_match('/^[1-9][0-9]?$/D', $data['adults'] ?? '')) {
        return false;
    }
    foreach (['children', 'infants', 'makkah', 'madinah'] as $key) {
        if (($data[$key] ?? '') !== '' && !preg_match('/^[0-9]{1,2}$/D', $data[$key])) return false;
    }
    if (($data['budget'] ?? '') !== '' && !preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', $data['budget'])) return false;
    if (!in_array($data['hotel'] ?? '', ['', '3-Star', '4-Star', '5-Star'], true)) return false;
    if (isset($fields['country'])) {
        return trim($data['country'] ?? '') !== '' && in_array($data['reply'] ?? '', ['Email', 'Phone', 'WhatsApp'], true);
    }
    $date = $data['date'] ?? '';
    $parsedDate = $date === '' ? null : DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return ($date === '' || ($parsedDate && $parsedDate->format('Y-m-d') === $date))
        && trim($data['airport'] ?? '') !== ''
        && in_array($data['destination'], ['Jeddah', 'Madina', 'Riyadh', 'Dammam'], true)
        && in_array($data['room'] ?? '', ['Double', 'Triple', 'Quad', 'Single'], true)
        && in_array($data['visa'] ?? '', ['Required', 'Not required'], true)
        && in_array($data['transport'] ?? '', ['Required', 'Not required'], true);
}

// The private counters expire after ten minutes and never store form contents.
function allowEnquiry(string $path, string $ip, string $key): bool
{
    umask(0077);
    $file = fopen($path, 'c+');
    if (!$file) throw new RuntimeException('Cannot open enquiry counters');
    try {
        if (!flock($file, LOCK_EX)) throw new RuntimeException('Cannot lock enquiry counters');
        $attempts = json_decode(stream_get_contents($file), true) ?? [];
        $cutoff = time() - 600;
        $attempts = array_values(array_filter($attempts, static fn ($attempt) => $attempt[0] > $cutoff));
        $visitor = hash_hmac('sha256', $ip, $key);
        $visitorAttempts = count(array_filter($attempts, static fn ($attempt) => $attempt[1] === $visitor));
        if (count($attempts) >= 30 || $visitorAttempts >= 6) return false;
        $attempts[] = [time(), $visitor];
        $updated = json_encode($attempts, JSON_THROW_ON_ERROR);
        rewind($file);
        if (!ftruncate($file, 0) || fwrite($file, $updated) !== strlen($updated) || !fflush($file)) {
            throw new RuntimeException('Cannot save enquiry counters');
        }
        return true;
    } finally {
        fclose($file);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405);
}

$settings = require __DIR__.'/enquiry-settings.php';
if (($_SERVER['HTTP_ORIGIN'] ?? '') !== $settings['origin']
    || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
    respond(403);
}
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') respond(415);
$bodyLimit = 16384;
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $bodyLimit) respond(413);
$body = file_get_contents('php://input', false, null, 0, $bodyLimit + 1);
if ($body === false) respond(400);
if (strlen($body) > $bodyLimit) respond(413);
$data = json_decode($body, true, 8);
if (json_last_error() !== JSON_ERROR_NONE) respond(400);
if (!is_array($data) || !validEnquiry($data)) respond(422);

// This directory is a sibling of public_html. Deploys and rollbacks leave it in place.
$private = dirname(__DIR__, 2).'/.axxis-mail';
$passwordPath = $private.'/smtp-password';
$autoloadPath = $private.'/vendor/autoload.php';
try {
    $smtp = file_exists($passwordPath);
    if ($smtp) {
        if (!is_readable($autoloadPath)) respond(503);
        $password = file_get_contents($passwordPath);
        if ($password === false || $password === '') respond(503);
        $rateKey = $password;
    } else {
        if (empty($settings['native_mail']) || !function_exists('mail')) respond(503);
        // Keep rate-limit identifiers private even on accounts without an SMTP password.
        umask(0077);
        if (!is_dir($private) && !mkdir($private, 0700) && !is_dir($private)) respond(503);
        $keyFile = fopen($private.'/rate-key', 'c+');
        if (!$keyFile || !flock($keyFile, LOCK_EX)) respond(503);
        $rateKey = stream_get_contents($keyFile);
        if ($rateKey === '') {
            $rateKey = random_bytes(32);
            if (fwrite($keyFile, $rateKey) !== 32 || !fflush($keyFile)) respond(503);
        }
        fclose($keyFile);
        if (strlen($rateKey) !== 32) respond(503);
    }
    if (!allowEnquiry($private.'/attempts.json', $_SERVER['REMOTE_ADDR'] ?? '', $rateKey)) {
        header('Retry-After: 600');
        respond(429);
    }

    $recipient = $data['topic'] === 'Booking Support' ? $settings['support'] : $settings['info'];
    $subject = 'Axxis Travels enquiry - '.$data['topic'];
    $labels = [
        'airport' => 'Departure airport', 'destination' => 'Destination airport',
        'package' => 'Package reference', 'makkah' => 'Nights in Makkah', 'madinah' => 'Nights in Madinah',
        'budget' => isset($data['country']) ? 'Budget per person (GBP)' : 'Budget (GBP)',
    ];
    unset($data['company_website'], $data['consent']);
    $lines = [];
    foreach ($data as $key => $value) {
        if (trim($value) === '') continue;
        $lines[] = ($labels[$key] ?? ucfirst($key)).': '.trim($value);
    }
    $body = implode("\n", $lines);
    if (!$smtp) {
        // Let the hosting account set the envelope sender. Only the validated reply address is visitor supplied.
        $accepted = mail($recipient, $subject, chunk_split(base64_encode($body)), [
            'Reply-To' => $data['email'],
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => 'base64',
        ]);
        if (!$accepted) error_log('Axxis hosting mail transport rejected an enquiry.');
        respond($accepted ? 202 : 502);
    }
    require $autoloadPath;
    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = 'smtp.hostinger.com';
    $mailer->Port = 465;
    $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mailer->SMTPAuth = true;
    $mailer->Username = $settings['info'];
    $mailer->Password = $password;
    $mailer->Timeout = 6;
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->setFrom($settings['info'], 'Axxis Travels');
    $mailer->addAddress($recipient);
    $mailer->addReplyTo($data['email']);
    $mailer->Subject = $subject;
    $mailer->Body = $body;
    respond($mailer->send() ? 202 : 502);
} catch (Throwable) {
    error_log('Axxis enquiry delivery failed.');
    respond(503);
}
