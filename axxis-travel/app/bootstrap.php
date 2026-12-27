<?php
require __DIR__.'/database.php';
require __DIR__.'/catalog.php';
date_default_timezone_set($cfg['timezone'] ?? 'Europe/London');
require __DIR__.'/session.php';
require __DIR__.'/request.php';
require __DIR__.'/enquiry.php';
require __DIR__.'/services.php';
require __DIR__.'/private-enquiry.php';
$secureTransport = in_array(strtolower((string)($_SERVER['HTTPS'] ?? '')), ['on','1'], true)
    || getenv('UMRAH_HTTPS') === '1';

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
if ($secureTransport && PHP_SAPI !== 'cli-server') {
    header('Strict-Transport-Security: max-age=31536000');
}
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
$pages = ['Home',...array_keys($catalogSections),...array_keys($travelServices),'Flights','Transportation',
    'Other Travel Services','About Us','Blogs & Umrah Guide','Contact Us','Get a Quote','B2B Travel Agents'];
$policies = ['Privacy Policy','Terms and Conditions','Booking Conditions','Cancellation and Refund Policy','Cookie Policy','Complaints Policy'];
$categories = ['3-Star','4-Star','5-Star','Economy','Luxury','Family','Group','Ramadan','Umrah and Holiday','December','Easter','School Holiday','Last-Minute','Tailor-Made'];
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
function redirect(string $page, string $message = '', array $query = [], string $fragment = ''): never {
    $_SESSION['message'] = $message;
    $anchor = $fragment !== '' ? '#'.rawurlencode($fragment) : '';
    header('Location: '.linkpage($page, $query).$anchor, true, 303);
    exit;
}
function csrf(): void {
    echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
function options(array $items, string $selected = ''): void {
    foreach ($items as $v) echo '<option'.($v === $selected ? ' selected' : '').'>'.h($v).'</option>';
}
function validDate(string $date): bool {
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)) return false;
    $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $day && $day->format('Y-m-d') === $date && $date >= date('Y-m-d');
}
function validNumber(string $value, int $min, int $max): bool {
    return strlen($value) <= strlen((string)$max) && ctype_digit($value) && (int)$value >= $min && (int)$value <= $max;
}
function isMoney(string $value): bool { return (bool)preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value); }
function price($amount): string { return '£'.number_format((float)$amount, fmod((float)$amount,1) == 0 ? 0 : 2); }
$page = get('page','Home');
if ($page === 'Ramadan Umrah') $page = 'Ramadan Umrah Packages';
$catalogSection = $catalogSections[$page] ?? null;
$servicePage = $travelServices[$page] ?? null;
$serviceName = get('service');
$enquiryService = isset($travelServices[$serviceName]) ? $serviceName : '';
$personalPage = $page === 'Get a Quote' && $enquiryService !== '';
$enquiryPage = in_array($page, ['Contact Us','Get a Quote','B2B Travel Agents'], true);
$formPage = $enquiryPage || $page === 'Admin';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if (isset($_GET['service']) && !$personalPage) rejectRequest(404, 'Unknown travel service.');
if ($personalPage && isset($_GET['package'])) rejectRequest(400, 'Please select one enquiry type.');
checkRequest($page, $secureTransport, $formPage, $cfg);
if ($formPage && function_exists('apache_setenv')) apache_setenv('no-gzip', '1');
$personalKey = $enquiryPage ? privateEnquiryKey() : null;
if ($formPage && (!$upgraded || !$db || ($enquiryPage && $personalKey === null))) {
    rejectRequest(503, 'Secure forms are temporarily unavailable. Please try again later.');
}
if ($page === 'Admin' && empty($cfg['admin_hash'])) rejectRequest(404, 'Page unavailable.');
session_name('__Host-AxxisSession');
if ($formPage || ($secureTransport && isset($_COOKIE[session_name()])
    && in_array(strtolower($_SERVER['HTTP_HOST'] ?? ''), formHosts($cfg), true))) startSiteSession();
$admin = $page === 'Admin' && !empty($_SESSION['admin']);
$notice = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
$error = '';
if ($isPost) require __DIR__.'/actions.php';

$packages = [];
$package = null;
$reviews = [];
$filters = [];
$airport = get('airport');
if (in_array($airport, $airports, true)) $filters['airport'] = $airport;
if (in_array(get('destination'),$destinations,true)) $filters['destination'] = get('destination');
if (validDate(get('date'))) $filters['date'] = get('date');
if (validNumber(get('adults'),1,99)) $filters['adults'] = get('adults');
$searchName = get('q');
if (preg_match('/^.{1,100}$/usD', $searchName)) $filters['q'] = $searchName;
if (isMoney(get('min_price'))) $filters['min_price'] = get('min_price');
if (validNumber(get('stars'),3,5)) $filters['stars'] = (int)get('stars');
if (in_array(get('nights'),['7','10','14'],true)) $filters['nights'] = (int)get('nights');
if (validNumber(get('party'),2,7)) $filters['party'] = (int)get('party');
if (in_array(get('sort'),['price-asc','price-desc'],true)) $filters['sort'] = get('sort');
if (isMoney(get('budget'))) $filters['budget'] = get('budget');
if (in_array(get('category'), $categories, true)) $filters['category'] = get('category');
$fromPage = isset($catalogSections[get('from')]) ? get('from') : 'Umrah Packages';
$sectionFilters = $filters;
if ($catalogSection !== null && $catalogSection[1] !== null) $sectionFilters['category'] = $catalogSection[1];
if ($catalogSection !== null) {
    $pageSize = 8;
    [$packages,$sampleCount,$resultCount,$pageCount,$currentPage] = catalogPage(
        $sectionFilters,$catalogSection[2],$pageSize,(int)get('pg')
    );
} elseif ($db && ($page === 'Home' || ($admin && $page === 'Admin'))) {
    $packages = livePackages([], $page === 'Home' ? 12 : null);
}
if ($page === 'Home' && !$packages) {
    $samples = demoPackages();
    foreach (['sample-airport-1','sample-ramadan-1','sample-family-1','sample-holiday-1'] as $id) {
        if (isset($samples[$id])) $packages[] = $samples[$id];
    }
}
if ($page === 'Package' || ($page === 'Get a Quote' && !$personalPage && get('package') !== '')) {
    $package = findPackage(get($page === 'Package' ? 'id' : 'package'));
    if (!$package) $page = 'Not found';
}
if ($page === 'Home' && $upgraded) {
    $reviews = query("SELECT r.body FROM reviews r INNER JOIN leads l ON l.id=r.lead_id
        WHERE r.published_at IS NOT NULL AND r.published_at <= CURRENT_TIMESTAMP
        AND l.status='Completed' AND TRIM(r.body) <> '' ORDER BY r.published_at DESC LIMIT 20")->fetchAll();
}
if (!in_array($page, array_merge($pages,$policies,['Admin','Package']), true)) {
    http_response_code(404);
    $page = 'Not found';
}
$home = $page === 'Home';
if (getenv('UMRAH_TRUST_EDGE') === '1' && $_SERVER['REQUEST_METHOD'] === 'GET'
    && $upgraded && session_status() === PHP_SESSION_NONE && http_response_code() === 200
    && ($home || $catalogSection !== null || $page === 'Package')) {
    header('X-Axxis-Cacheable: guest');
}
