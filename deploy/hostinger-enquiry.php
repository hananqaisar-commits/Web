<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

date_default_timezone_set('Europe/London');
umask(0077);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $result = ['status' => 'unconfirmed']): never
{
    http_response_code($status);
    echo json_encode($result, JSON_THROW_ON_ERROR);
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
        'Flights' => $common + flightFields(),
        'Airport Quote' => $common + ['airport' => 100, 'month' => 9, 'days' => 2, 'persons' => 2],
        'Umrah', 'B2B Travel Agents' => $common + $travel + [
            'package' => 71, 'category' => 60, 'date' => 10, 'infants' => 2, 'makkah' => 2,
            'madinah' => 2, 'room' => 20, 'visa' => 20, 'transport' => 20,
        ],
        'International Tours', 'Visa Assistance', 'Hotels' => $common + $travel + [
            'country' => 80, 'dates' => 120, 'services' => 180,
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
    if ($phone !== '' && (!preg_match('/^\+?[0-9 ().-]+$/D', $phone)
        || !preg_match('/^[0-9]{6,15}$/D', preg_replace('/[^0-9]/', '', $phone)))) return false;
    if ($topic === 'Flights') return $phone !== '' && validFlights($data);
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
        return trim($data['country'] ?? '') !== '';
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

function flightFields(): array
{
    $fields = ['trip'=>12, 'returnDate'=>10, 'cabin'=>20, 'airline'=>80, 'adults'=>2, 'children'=>2, 'infants'=>2];
    foreach (['', '2', '3', '4', '5'] as $n) {
        $fields += ['airport'.$n=>100, 'destination'.$n=>100, 'date'.$n=>10];
    }
    return $fields;
}

function validFlights(array $data): bool
{
    $trip = $data['trip'] ?? '';
    if (!in_array($trip, ['Return', 'One-way', 'Multi-city'], true)
        || !in_array($data['cabin'] ?? '', ['Economy', 'Premium Economy', 'Business', 'First Class'], true)) return false;
    foreach (['adults', 'children', 'infants'] as $key) {
        if (!preg_match('/^(?:[0-9]|1[0-9]|20)$/D', $data[$key] ?? '')) return false;
    }
    if ((int)$data['adults'] < 1) return false;
    $previous = date('Y-m-d');
    $validDate = static function (string $date) use (&$previous): bool {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < $previous) return false;
        $previous = $date;
        return true;
    };
    $last = 0;
    for ($i = 1; $i <= 5; $i++) {
        $n = $i === 1 ? '' : $i;
        if (!isset($data['airport'.$n]) && !isset($data['destination'.$n]) && !isset($data['date'.$n])) continue;
        $from = trim($data['airport'.$n] ?? '');
        $to = trim($data['destination'.$n] ?? '');
        if ($last + 1 !== $i || $from === '' || $to === '' || strcasecmp($from, $to) === 0
            || !$validDate($data['date'.$n] ?? '')) return false;
        $last = $i;
    }
    if ($trip === 'Return') return $last === 1 && $validDate($data['returnDate'] ?? '');
    return !isset($data['returnDate']) && ($trip === 'Multi-city' ? $last >= 2 : $last === 1);
}

// Keep only short-lived keyed hashes and statuses outside public_html. Never log customer details.
function updateState(string $dir, callable $change): mixed
{
    $path = $dir.'/deliveries.json';
    $lock = fopen($dir.'/deliveries.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException();
    try {
        $state = is_file($path) ? json_decode(file_get_contents($path), true, 8, JSON_THROW_ON_ERROR) : [];
        $before = $state;
        foreach ($state as $key => $item) {
            if ($item['until'] <= time()) unset($state[$key]);
        }
        $result = $change($state);
        if ($state !== $before) {
            $json = json_encode($state, JSON_THROW_ON_ERROR);
            if (file_put_contents($path.'.tmp', $json) !== strlen($json) || !rename($path.'.tmp', $path)) {
                throw new RuntimeException();
            }
        }
        return $result;
    } finally {
        fclose($lock);
    }
}

function enquiryBody(array $data): string
{
    $labels = [
        'itinerary'=>'Itinerary', 'package'=>'Reference', 'category'=>'Category', 'trip'=>'Trip',
        'country'=>'Departure country', 'airport'=>'From', 'destination'=>'To', 'date'=>'Departure date',
        'returnDate'=>'Return date', 'dates'=>'Dates', 'month'=>'Month', 'days'=>'Days', 'persons'=>'Travellers',
        'adults'=>'Adults', 'children'=>'Children', 'infants'=>'Infants', 'cabin'=>'Cabin', 'airline'=>'Airline',
        'hotel'=>'Hotel', 'room'=>'Room', 'makkah'=>'Makkah nights', 'madinah'=>'Madinah nights',
        'visa'=>'Visa assistance', 'transport'=>'Transport', 'services'=>'Services',
        'budget'=>isset($data['country']) ? 'Budget per person (£)' : 'Budget (£)',
    ];
    $details = [];
    foreach ($labels as $key => $label) {
        if (trim($data[$key] ?? '') !== '') $details[] = $label.': '.$data[$key];
    }
    for ($i = 2; isset($data['airport'.$i]); $i++) {
        $details[] = "Flight $i: ".$data['airport'.$i].' → '.$data['destination'.$i].' ('.$data['date'.$i].')';
    }
    $lines = ['Axxis Travels | '.$data['topic'], '', 'Name: '.$data['name'], 'Email: '.$data['email']];
    if (!empty($data['phone'])) $lines[] = 'Phone: '.$data['phone'];
    if ($details) $lines = [...$lines, '', 'Travel details', ...$details];
    if (trim($data['message'] ?? '') !== '') $lines = [...$lines, '', 'Message', trim($data['message'])];
    return implode("\n", $lines);
}

function sendEmail(array $settings, array $data, string $private): bool
{
    $recipient = $data['topic'] === 'Booking Support' ? $settings['support'] : $settings['info'];
    $subject = 'Axxis Travels enquiry - '.$data['topic'];
    $body = enquiryBody($data);
    $passwordPath = $private.'/smtp-password';
    if (!file_exists($passwordPath)) {
        return mail($recipient, $subject, chunk_split(base64_encode($body)), [
            'Reply-To' => $data['email'],
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => 'base64',
        ]);
    }

    // Authenticated SMTP is configured outside public_html. Never retry through another transport.
    $password = file_get_contents($passwordPath);
    if ($password === false || $password === '') return false;
    require $private.'/vendor/autoload.php';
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
    return $mailer->send();
}

$settings = require __DIR__.'/enquiry-settings.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405);
}
$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
$expectedOrigin = match ($host) {
    'axxistravel.com' => 'https://axxistravel.com',
    'axxistravel.co.uk' => $settings['origin'],
    default => null,
};
if (!$expectedOrigin || ($_SERVER['HTTP_ORIGIN'] ?? '') !== $expectedOrigin
    || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') respond(403);
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') respond(415);
$limit = 16384;
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) respond(413);
$raw = file_get_contents('php://input', false, null, 0, $limit + 1);
if ($raw === false || strlen($raw) > $limit) respond(413);
$data = json_decode($raw, true, 8);
if (!is_array($data)) respond(400);
if (!validEnquiry($data)) respond(422);

$private = dirname(__DIR__, 2).'/.axxis-mail';
try {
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
    ksort($data);
    $receipt = hash_hmac('sha256', json_encode($data, JSON_THROW_ON_ERROR), $rateKey);
    $visitor = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', $rateKey);
    $decision = updateState($private, static function (&$state) use ($visitor, $receipt) {
        if (isset($state[$receipt])) return $state[$receipt]['status'];
        $attempts = array_column($state, 'visitor');
        if (count($attempts) >= 30 || count(array_keys($attempts, $visitor, true)) >= 6) return 'limit';
        $state['try:'.bin2hex(random_bytes(12))] = ['visitor'=>$visitor, 'until'=>time()+600];
        $state[$receipt] = ['status'=>'sending', 'until'=>time()+90];
        return 'send';
    });
    if ($decision === 'limit') {
        header('Retry-After: 600');
        respond(429);
    }
    if ($decision === 'sending') respond(409);
    if ($decision === 'send') {
        $accepted = false;
        try {
            $accepted = sendEmail($settings, $data, $private);
        } finally {
            updateState($private, static function (&$state) use ($receipt, $accepted) {
                if (!$accepted) unset($state[$receipt]);
                else $state[$receipt] = ['status'=>'accepted', 'until'=>time()+600];
            });
        }
        if (!$accepted) {
            error_log('Axxis mail transport rejected an enquiry.');
            respond(502);
        }
    }
    respond(202, ['status'=>'accepted']);
} catch (Throwable) {
    error_log('Enquiry service unavailable.');
    respond(503);
}
