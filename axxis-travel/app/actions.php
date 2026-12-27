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
        header('Retry-After: 600');
        throw new InvalidArgumentException('Too many attempts. Please wait ten minutes and try again.');
    }
    if (random_int(1,100) === 1) query('DELETE FROM login_attempts WHERE started < ?',[$now-600]);
}

function saveEnquiry(string $action): never {
    global $airports, $destinations, $choices, $categories, $page, $db, $cfg, $personalKey, $enquiryService;
    $contact = $action === 'contact';
    $personal = $action === 'personal-enquiry';
    $name = post('name');
    $email = post('email');
    $phone = post('phone');
    $nonce = post('request');
    if (!preg_match('/^[a-f0-9]{32}$/D', $nonce) || !$name || strlen($name)>255 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email)>254 ||
        ((!$contact || $phone !== '') && !preg_match('/^[+()0-9 .-]{6,40}$/D', $phone)) || post('consent') !== '1') {
        throw new InvalidArgumentException('Enter your contact details and confirm how they will be used.');
    }
    if ($contact) {
        $message = post('message');
        if ($message === '' || !preg_match('/^.{1,2000}$/usD', $message)) {
            throw new InvalidArgumentException('Enter a message of up to 2,000 characters.');
        }
        $data = ['source'=>'Contact Us','message'=>$message];
    } elseif ($personal) {
        $data = personalEnquiryDetails($enquiryService, $choices['hotel']);
    } else {
        $data = travelEnquiryDetails($airports, $destinations, $choices, $categories);
    }
    // The existing UNIQUE ref makes retries of one form safe across both proxies.
    $ref = substr(hash_hmac('sha256', 'reference:'.$nonce, $_SESSION['enquiry_secret']), 0, 20);
    $record = encryptPrivateEnquiry(['name'=>$name,'email'=>$email,'phone'=>$phone,'details'=>$data], $ref, $personalKey);
    $notify = !empty($cfg['notification_email']);
    if ($notify) $db->beginTransaction();
    try {
        query('INSERT INTO leads (ref,name,email,phone,details) VALUES (?,?,?,?,?)',
            [$ref,'','','',$record]);
        if ($notify) {
            query('INSERT INTO enquiry_outbox (lead_id) VALUES (?)',[(int)$db->lastInsertId()]);
            $db->commit();
        }
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        if (($e->errorInfo[1] ?? null) !== 1062 || !query('SELECT id FROM leads WHERE ref=?',[$ref])->fetch()) throw $e;
    }
    $confirmation = $contact ? 'Message received.' : 'Enquiry received.';
    redirect(
        $page,
        $confirmation.' Your reference is '.$ref.'.'.($contact ? '' : ' Availability and booking still need confirmation.'),
        query: $personal && $enquiryService !== '' ? ['service'=>$enquiryService] : [],
        fragment: $contact ? 'contact-message' : ($personal ? 'personal-enquiry' : '')
    );
}

function personalEnquiryDetails(string $service, array $hotelCategories): array {
    $fields = [
        'country'=>['Departure country',1,80],
        'airport'=>['Departure airport',0,100],
        'destination'=>['Destination',1,120],
        'dates'=>['Preferred travel dates',0,120],
        'services'=>['Services required',0,180],
        'message'=>['Additional requirements',0,2000],
    ];
    $details = ['Source'=>'Personalised Enquiry','Requested service'=>$service];
    foreach ($fields as $key=>[$label,$min,$max]) {
        $value = post($key);
        if (!preg_match('/^.{'.$min.','.$max.'}$/usD', $value)) {
            throw new InvalidArgumentException('Check the required fields and keep each answer within its length limit.');
        }
        $details[$label] = $value;
    }
    $adults = post('adults');
    $children = post('children') === '' ? '0' : post('children');
    $budget = post('budget');
    $hotel = post('hotel');
    $reply = post('reply');
    if (!validNumber($adults,1,99) || !validNumber($children,0,99) ||
        ($budget !== '' && !isMoney($budget)) || ($hotel !== '' && !in_array($hotel,$hotelCategories,true)) ||
        !in_array($reply,['Email','Phone','WhatsApp'],true)) {
        throw new InvalidArgumentException('Check the traveller numbers, budget, hotel category and reply method.');
    }
    return $details + ['Adults'=>$adults,'Children'=>$children,'Budget per person (£)'=>$budget,
        'Hotel category'=>$hotel,'Preferred reply method'=>$reply];
}

function travelEnquiryDetails(array $airports, array $destinations, array $choices, array $categories): array {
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
        !preg_match('/^.{0,2000}$/usD',post('message'))) throw new InvalidArgumentException('Check your date, budget and message.');
    foreach (['date','budget','message'] as $key) $data[$key] = post($key);
    if (in_array(post('category'),$categories,true)) $data['category'] = post('category');
    if (post('package') !== '') {
        $selected = findPackage(post('package'));
        if (!$selected) throw new InvalidArgumentException('This package is no longer listed. Please choose another package.');
        $data['package'] = $selected['id'];
        $data['title'] = $selected['title'];
        if (!empty($selected['sample'])) $data['package type'] = 'Sample itinerary';
    }
    return $data;
}

function submittedPackageOptions(): array {
    global $packagePhotos;
    $stars = post('hotel_stars');
    $party = post('party_size');
    $photo = post('photo');
    if (($stars !== '' && !validNumber($stars,3,5)) ||
        ($party !== '' && !validNumber($party,2,7)) ||
        ($photo !== '' && !isset($packagePhotos[$photo]))) {
        throw new InvalidArgumentException('Check the hotel class, group size and cover photo.');
    }
    return [$stars === '' ? null : (int)$stars, $party === '' ? null : (int)$party, $photo ?: null];
}

function savePackageOptions(int $id, array $options): void {
    query('INSERT INTO package_options (package_id,hotel_stars,party_size,photo) VALUES (?,?,?,?)
        ON DUPLICATE KEY UPDATE hotel_stars=?,party_size=?,photo=?', [$id,...$options,...$options]);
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
        checkLimit('admin:'.clientAddress());
        if (!empty($cfg['admin_hash']) && password_verify($password,$cfg['admin_hash'])) {
            session_regenerate_id(true);
            $_SESSION = ['admin'=>true,'csrf'=>bin2hex(random_bytes(32)),'started_at'=>time(),'last_seen'=>time()];
            redirect('Admin');
        }
        throw new InvalidArgumentException('Sign-in failed. Check your details.');
    }
    if (($action === 'contact' && $page === 'Contact Us')
        || ($action === 'enquiry' && !$personalPage && in_array($page,['Get a Quote','B2B Travel Agents'],true))
        || ($action === 'personal-enquiry' && $personalPage)) {
        if (!$db) throw new InvalidArgumentException('Online requests are currently unavailable. Please try again later.');
        verifyEnquiry($action);
        saveEnquiry($action);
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
        $packageOptions = $packageOptionsAvailable ? submittedPackageOptions() : null;
        if ($packageOptions !== null) $db->beginTransaction();
        query('INSERT INTO packages (title,category,airport,price,nights,details) VALUES (?,?,?,?,?,?)',
            [post('title'),post('category'),post('airport'),post('price'),post('nights'),post('details')]);
        if ($packageOptions !== null) {
            savePackageOptions((int)$db->lastInsertId(),$packageOptions);
            $db->commit();
        }
        redirect('Admin','Package added.');
    }
    if ($action === 'package_options' && $packageOptionsAvailable) {
        $id = post('id');
        if (!ctype_digit($id) || !query('SELECT id FROM packages WHERE id=?',[$id])->fetchColumn()) {
            throw new InvalidArgumentException('This package is no longer listed.');
        }
        savePackageOptions((int)$id,submittedPackageOptions());
        redirect('Admin','Package options updated.');
    }
    if (in_array($action, ['delete','status','moderate'], true)
        && !preg_match('/^[1-9][0-9]{0,9}$/D',post('id'))) {
        throw new InvalidArgumentException('Invalid record.');
    }
    if ($action === 'delete') {
        query('DELETE FROM packages WHERE id=?',[(int)post('id')]);
        redirect('Admin','Package removed.');
    }
    if ($action === 'status' && in_array(post('status'),$statuses,true)) {
        query('UPDATE leads SET status=? WHERE id=?',[post('status'),(int)post('id')]);
        redirect('Admin','Enquiry updated.');
    }
    if ($action === 'moderate' && $upgraded && in_array(post('decision'),['publish','hide'],true)) {
        query("UPDATE reviews SET published_at=IF(?='publish',CURRENT_TIMESTAMP,NULL) WHERE lead_id=?",
            [post('decision'),(int)post('id')]);
        redirect('Admin','Review visibility updated.');
    }
    throw new InvalidArgumentException('Action not completed.');
} catch (InvalidArgumentException $e) {
    if (http_response_code() === 200) http_response_code(422);
    $error = $e->getMessage();
} catch (Throwable $e) {
    if ($db && $db->inTransaction()) $db->rollBack();
    http_response_code(503);
    error_log('Axxis Travel request failed, code '.$e->getCode());
    $error = 'Unable to complete this request. Please try again.';
}
