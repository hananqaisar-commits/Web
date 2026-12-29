<?php

declare(strict_types=1);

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

function deliveryStatus(string $dir, string $receipt): never
{
    $status = updateState($dir, static function (&$state) use ($receipt) {
        $ticket = $state[$receipt] ?? null;
        if (!$ticket) return 'expired';
        return $state[$ticket['message'] ?? '']['status'] ?? 'pending';
    });
    if ($status === 'delivered') respond(200, ['status'=>'delivered']);
    if ($status === 'pending') respond(202, ['status'=>'pending', 'receipt'=>$receipt]);
    respond($status === 'failed' ? 502 : 410);
}

function webhook(array $config, string $dir, string $raw): never
{
    $signature = 'sha256='.hash_hmac('sha256', $raw, $config['app_secret']);
    if (!hash_equals($signature, $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '')) respond(403);
    $event = json_decode($raw, true, 32);
    if (($event['object'] ?? '') !== 'whatsapp_business_account') respond(400);
    $updates = [];
    foreach ($event['entry'] ?? [] as $entry) {
        foreach ($entry['changes'] ?? [] as $change) {
            $value = $change['value'] ?? [];
            if (($value['metadata']['phone_number_id'] ?? '') !== $config['phone_id']) continue;
            foreach ($value['statuses'] ?? [] as $status) {
                if (($status['recipient_id'] ?? '') !== $config['recipient'] || empty($status['id'])) continue;
                $outcome = match ($status['status'] ?? '') {
                    'delivered', 'read' => 'delivered',
                    'failed' => 'failed',
                    default => null,
                };
                if ($outcome) $updates['msg:'.hash('sha256', $status['id'])] = $outcome;
            }
        }
    }
    // A callback can race the API response. Match only by the provider's exact message ID.
    if ($updates) updateState($dir, static function (&$state) use ($updates) {
        foreach ($updates as $key => $status) {
            if (($state[$key]['status'] ?? '') === 'delivered') continue;
            $state[$key] = ['status'=>$status, 'until'=>time()+1200];
        }
    });
    respond(200, ['received'=>true]);
}

function templatePayload(array $config, array $data): array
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
    $values = [$data['topic'], $data['name'], $data['email'], $data['phone'] ?? '', implode(' · ', $details), $data['message'] ?? ''];
    $parameters = array_map(static function ($value) {
        $text = preg_replace('/\s+/u', ' ', trim($value));
        return ['type'=>'text', 'text'=>$text === '' ? '—' : $text];
    }, $values);
    return ['messaging_product'=>'whatsapp', 'to'=>$config['recipient'], 'type'=>'template',
        'template'=>['name'=>$config['template'], 'language'=>['code'=>$config['language']],
            'components'=>[['type'=>'body', 'parameters'=>$parameters]]]];
}

function sendTemplate(array $config, array $payload): ?string
{
    $url = 'https://graph.facebook.com/'.$config['version'].'/'.$config['phone_id'].'/messages';
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_POST=>true, CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>4, CURLOPT_TIMEOUT=>12,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json', 'Authorization: Bearer '.$config['access_token']],
        CURLOPT_POSTFIELDS=>json_encode($payload, JSON_THROW_ON_ERROR),
    ]);
    $response = curl_exec($request);
    $code = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    if (!$response || $code !== 200) {
        error_log('Enquiry provider request failed with HTTP '.(int)$code);
        return null;
    }
    $result = json_decode($response, true);
    return $result['messages'][0]['id'] ?? null;
}

$settings = require __DIR__.'/enquiry-settings.php';
$dir = dirname(__DIR__, 2).'/.axxis-whatsapp';
$callback = isset($_GET['webhook']);
$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'POST' && !($callback && $method === 'GET')) {
    header('Allow: POST');
    respond(405);
}
if (!$callback && (($_SERVER['HTTP_ORIGIN'] ?? '') !== $settings['origin']
    || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin')) respond(403);
if ($method === 'POST' && strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') respond(415);
$limit = $callback ? 1048576 : 16384;
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) respond(413);
$raw = file_get_contents('php://input', false, null, 0, $limit + 1);
if ($raw === false || strlen($raw) > $limit) respond(413);
$data = json_decode($raw, true, 8);
$poll = !$callback && isset($data['receipt']);
if (!$callback) {
    if (!is_array($data)) respond(400);
    if ($poll) {
        if (count($data) !== 1 || !is_string($data['receipt']) || !preg_match('/^[a-f0-9]{64}$/D', $data['receipt'])) respond(422);
    } elseif (!validEnquiry($data)) respond(422);
}
try {
    if (!is_readable($dir.'/config.json')) respond(503);
    $config = $settings + json_decode(file_get_contents($dir.'/config.json'), true, 4, JSON_THROW_ON_ERROR);
    foreach (['access_token','app_secret','verify_token','phone_id','language','template','version'] as $key) {
        if (!is_string($config[$key] ?? null) || trim($config[$key]) === '' || strpbrk($config[$key], "\r\n") !== false) respond(503);
    }
    if (!preg_match('/^[0-9]+$/D', $config['phone_id']) || !preg_match('/^v[0-9]+\.0$/D', $config['version'])) respond(503);
    if ($callback && $method === 'GET') {
        if (($_GET['hub_mode'] ?? '') !== 'subscribe' || !is_string($_GET['hub_verify_token'] ?? null)
            || !hash_equals($config['verify_token'], $_GET['hub_verify_token'])
            || !is_string($_GET['hub_challenge'] ?? null) || !ctype_digit($_GET['hub_challenge'])) respond(403);
        header('Content-Type: text/plain');
        exit($_GET['hub_challenge']);
    }
    if ($callback) webhook($config, $dir, $raw);
    if ($poll) deliveryStatus($dir, $data['receipt']);

    // Duplicate submissions (including a retry after a timeout) reuse the same delivery.
    ksort($data);
    $receipt = hash_hmac('sha256', json_encode($data, JSON_THROW_ON_ERROR), $config['app_secret']);
    $visitor = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', $config['app_secret']);
    $decision = updateState($dir, static function (&$state) use ($visitor, $receipt) {
        if (isset($state[$receipt]) && ($state[$state[$receipt]['message'] ?? '']['status'] ?? '') !== 'failed') return 'existing';
        $attempts = array_column($state, 'visitor');
        if (count($attempts) >= 30 || count(array_keys($attempts, $visitor, true)) >= 6) return 'limit';
        $state['try:'.bin2hex(random_bytes(12))] = ['visitor'=>$visitor, 'until'=>time()+600];
        $state[$receipt] = ['until'=>time()+60];
        return 'send';
    });
    if ($decision === 'limit') {
        header('Retry-After: 600');
        respond(429);
    }
    if ($decision === 'send') {
        $id = sendTemplate($config, templatePayload($config, $data));
        updateState($dir, static function (&$state) use ($receipt, $id) {
            if (!$id) unset($state[$receipt]);
            else $state[$receipt] = ['message'=>'msg:'.hash('sha256', $id), 'until'=>time()+600];
        });
        if (!$id) respond(502);
    }
    deliveryStatus($dir, $receipt);
} catch (Throwable) {
    error_log('Enquiry service unavailable.');
    respond(503);
}
