<?php
if (!hash_equals($_SESSION['csrf'], post('csrf'))) {
    http_response_code(403);
    $error = 'This form has expired. Check your details and try again.';
    return;
}

function checkLimit(string $key): void {
    $bucket = hash('sha256', $key);
    $now = time();
    query('INSERT INTO login_attempts (bucket,started,attempts) VALUES (?,?,1)
        ON DUPLICATE KEY UPDATE attempts=IF(started < ?,1,attempts+1),started=IF(started < ?,?,started)',
        [$bucket,$now,$now-600,$now-600,$now]);
    if (query('SELECT attempts FROM login_attempts WHERE bucket=?',[$bucket])->fetchColumn() > 12) {
        http_response_code(429);
        throw new InvalidArgumentException('Too many attempts. Please wait ten minutes and try again.');
    }
    if (random_int(1,100) === 1) query('DELETE FROM login_attempts WHERE started < ?',[$now-600]);
}

function saveEnquiry(): never {
    global $airports, $destinations, $choices, $categories, $page;
    $name = post('name');
    $email = post('email');
    $phone = post('phone');
    $nonce = post('request');
    if (!preg_match('/^[a-f0-9]{32}$/D', $nonce) || !$name || strlen($name)>255 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email)>254 ||
        !preg_match('/^[+()0-9 .-]{6,40}$/D', $phone) || !post('consent')) {
        throw new InvalidArgumentException('Enter your contact details and confirm consent to send your request.');
    }
    $data = [];
    foreach (['airport'=>$airports,'destination'=>$destinations] + $choices as $key=>$allowed) {
        if (!in_array(post($key),$allowed,true)) throw new InvalidArgumentException('Please check your travel options.');
        $data[$key] = post($key);
    }
    foreach (['adults'=>1,'children'=>0,'infants'=>0,'makkah'=>0,'madinah'=>0] as $key=>$min) {
        if (!(in_array($key,['makkah','madinah']) && post($key)==='') && !validNumber(post($key),$min,99)) {
            throw new InvalidArgumentException('Please check your passenger numbers and stay length.');
        }
        $data[$key] = post($key);
    }
    if ((post('date') && !validDate(post('date'))) || (post('budget') !== '' && !isMoney(post('budget'))) ||
        strlen(post('message')) > 8000) throw new InvalidArgumentException('Check your date, budget and message.');
    foreach (['date','budget','message'] as $key) $data[$key] = post($key);
    if (in_array(post('category'),$categories,true)) $data['category'] = post('category');
    if (post('package') !== '') {
        $selected = ctype_digit(post('package')) ? query('SELECT id,title FROM packages WHERE id=?',[post('package')])->fetch() : null;
        if (!$selected) throw new InvalidArgumentException('This package is no longer listed. Please choose another package.');
        $data['package'] = $selected['id'];
        $data['title'] = $selected['title'];
    }
    // The existing UNIQUE ref makes retries of one form safe across both proxies.
    $ref = substr(hash_hmac('sha256', $nonce, $_SESSION['csrf']), 0, 20);
    try {
        query('INSERT INTO leads (ref,name,email,phone,details) VALUES (?,?,?,?,?)',
            [$ref,$name,$email,$phone,json_encode($data,JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) !== 1062 || !query('SELECT id FROM leads WHERE ref=?',[$ref])->fetch()) throw $e;
    }
    redirect($page, 'Enquiry received. Your reference is '.$ref.'. Availability and booking still need confirmation.');
}

$action = post('action');
try {
    if ($action === 'logout' && $admin && $page === 'Admin') {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('Admin');
    }
    if ($action === 'login' && $page === 'Admin') {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($upgraded) checkLimit('admin:'.($_SERVER['REMOTE_ADDR'] ?? ''));
        if (!empty($cfg['admin_hash']) && password_verify($password,$cfg['admin_hash'])) {
            session_regenerate_id(true);
            $_SESSION = ['admin'=>true,'csrf'=>bin2hex(random_bytes(32))];
            redirect('Admin');
        }
        throw new InvalidArgumentException('Sign-in failed. Check your details.');
    }
    if ($action === 'enquiry' && in_array($page,['Home','Get a Quote','Contact Us','B2B Travel Agents'],true)) {
        if (!$db) throw new InvalidArgumentException('Online requests are currently unavailable. Please try again later.');
        saveEnquiry();
    }
    if (!$admin || $page !== 'Admin') {
        http_response_code(403);
        throw new InvalidArgumentException('This action is unavailable.');
    }
    if (!$db) throw new InvalidArgumentException('The database is currently unavailable. Please try again later.');
    if ($action === 'package') {
        if (!post('title') || strlen(post('title'))>255 || !in_array(post('category'),$categories,true) ||
            !in_array(post('airport'),$airports,true) || !isMoney(post('price')) || !validNumber(post('nights'),1,365) ||
            !post('details') || strlen(post('details'))>60000) throw new InvalidArgumentException('Check the package details and price.');
        query('INSERT INTO packages (title,category,airport,price,nights,details) VALUES (?,?,?,?,?,?)',
            [post('title'),post('category'),post('airport'),post('price'),post('nights'),post('details')]);
        redirect('Admin','Package added.');
    }
    if ($action === 'delete') {
        query('DELETE FROM packages WHERE id=?',[(int)post('id')]);
        redirect('Admin','Package removed.');
    }
    if ($action === 'status' && in_array(post('status'),$statuses,true)) {
        query('UPDATE leads SET status=? WHERE id=?',[post('status'),(int)post('id')]);
        redirect('Admin','Enquiry updated.');
    }
    if ($action === 'moderate' && $upgraded) {
        query("UPDATE reviews SET published_at=IF(?='publish',CURRENT_TIMESTAMP,NULL) WHERE lead_id=?",
            [post('decision'),(int)post('id')]);
        redirect('Admin','Review visibility updated.');
    }
    throw new InvalidArgumentException('Action not completed.');
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
} catch (Throwable $e) {
    error_log('UmrahCare request failed, code '.$e->getCode());
    $error = 'Unable to complete this request. Please try again.';
}
