<?php
require __DIR__.'/database.php';
date_default_timezone_set($cfg['timezone'] ?? 'Europe/London');
session_start([
    'use_strict_mode' => true,
    'use_only_cookies' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) || !empty($cfg['secure_cookies']) || getenv('UMRAH_HTTPS') === '1',
]);
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
$pages = ['Home','Umrah Packages','Ramadan Umrah','Umrah Visa','Hotels','Flights','Transportation',
    'Other Travel Services','About Us','Blogs & Umrah Guide','Contact Us','Get a Quote','B2B Travel Agents'];
$policies = ['Privacy Policy','Terms and Conditions','Booking Conditions','Cancellation and Refund Policy','Cookie Policy','Complaints Policy'];
$categories = ['3-Star','4-Star','5-Star','Economy','Luxury','Family','Group','Ramadan','December','Easter','School Holiday','Last-Minute','Tailor-Made'];
$airports = ['London Heathrow','London Gatwick','Manchester','Birmingham','Edinburgh','Glasgow'];
$destinations = ['Makkah','Madinah','Makkah & Madinah'];
$statuses = ['New','Contacted','Quotation Sent','Follow-Up','Confirmed','Completed','Closed'];
$choices = ['hotel'=>['3-Star','4-Star','5-Star'], 'room'=>['Double','Triple','Quad','Single'],
    'visa'=>['Required','Not required'], 'transport'=>['Required','Not required']];
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function field(array $from, string $key, string $fallback = ''): string {
    return is_string($from[$key] ?? null) ? trim($from[$key]) : $fallback;
}
function get(string $key, string $fallback = ''): string { return field($_GET,$key,$fallback); }
function post(string $key, string $fallback = ''): string { return field($_POST,$key,$fallback); }
function linkpage(string $p, array $params = []): string { return '?'.http_build_query(['page'=>$p] + $params); }
function redirect(string $page, string $message = '', array $query = []): never {
    $_SESSION['message'] = $message;
    header('Location: '.linkpage($page, $query), true, 303);
    exit;
}
function csrf(): void {
    echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
function options(array $items, string $selected = ''): void {
    foreach ($items as $v) echo '<option'.($v === $selected ? ' selected' : '').'>'.h($v).'</option>';
}
function validDate(string $date): bool {
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $day && $day->format('Y-m-d') === $date && $date >= date('Y-m-d');
}
function validNumber(string $value, int $min, int $max): bool {
    return ctype_digit($value) && (int)$value >= $min && (int)$value <= $max;
}
function isMoney(string $value): bool { return (bool)preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value); }
function price($amount): string { return '£'.number_format((float)$amount, fmod((float)$amount,1) == 0 ? 0 : 2); }
function customer(): ?array {
    global $upgraded;
    return $upgraded && isset($_SESSION['customer'])
        ? (query('SELECT id,name,email FROM customers WHERE id=?', [$_SESSION['customer']])->fetch() ?: null) : null;
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$page = get('page','Home');
$admin = !empty($_SESSION['admin']);
$user = customer();
$notice = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__.'/actions.php';
}
if ($page === 'Dashboard' && !$user) redirect('Login');
if ($user && in_array($page, ['Login','Register'], true)) redirect('Dashboard');

$packages = [];
$package = null;
$reviews = [];
$filters = [];
$airport = get('airport');
if (in_array($airport, $airports, true)) $filters['airport'] = $airport;
if (in_array(get('destination'),$destinations,true)) $filters['destination'] = get('destination');
if (validDate(get('date'))) $filters['date'] = get('date');
if (validNumber(get('adults'),1,99)) $filters['adults'] = get('adults');
if (isMoney(get('budget'))) $filters['budget'] = get('budget');
if (in_array(get('category'), $categories, true)) $filters['category'] = get('category');
if ($page === 'Ramadan Umrah') $filters['category'] = 'Ramadan';
if ($db && (in_array($page,['Home','Umrah Packages','Ramadan Umrah'],true) || ($admin && $page === 'Admin'))) {
    $where = [];
    $args = [];
    if ($page === 'Umrah Packages' || $page === 'Ramadan Umrah') {
        foreach (['airport'=>'airport = ?', 'category'=>'category = ?', 'budget'=>'price <= ?'] as $key=>$condition) {
            if (isset($filters[$key])) { $where[] = $condition; $args[] = $filters[$key]; }
        }
    }
    $packages = query('SELECT id,title,category,airport,price,nights FROM packages'.
        ($where ? ' WHERE '.implode(' AND ', $where) : '').' ORDER BY id DESC', $args)->fetchAll();
}
if ($page === 'Package' || ($page === 'Get a Quote' && get('package') !== '')) {
    $id = get($page === 'Package' ? 'id' : 'package');
    $package = $db && ctype_digit($id) ? query('SELECT * FROM packages WHERE id=?',[$id])->fetch() : null;
    if (!$package) $page = 'Not found';
}
if ($page === 'Home' && $upgraded) {
    $reviews = query("SELECT r.body FROM reviews r INNER JOIN leads l ON l.id=r.lead_id
        WHERE r.published_at IS NOT NULL AND r.published_at <= CURRENT_TIMESTAMP
        AND l.status='Completed' AND TRIM(r.body) <> '' ORDER BY r.published_at DESC LIMIT 20")->fetchAll();
}
if (!in_array($page, array_merge($pages,$policies,['Admin','Dashboard','Login','Register','Package']), true)) {
    http_response_code(404);
    $page = 'Not found';
}
$home = $page === 'Home';
