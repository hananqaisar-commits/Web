<?php
// Bind a fresh form to this session and action without requiring JavaScript.
// The same token is valid on retries so the lead reference remains idempotent.
function enquirySignature(string $nonce, string $action): string {
    global $page, $enquiryService;
    // The CSRF token is visible to the browser. This separate key never leaves PHP.
    $context = [$_SERVER['HTTP_HOST'], $page, $action, $enquiryService, get('package'), get('category'), $nonce];
    return hash_hmac('sha256', serialize($context), $_SESSION['enquiry_secret']);
}

function enquiryFields(string $action): void {
    // Never sign a caller-supplied request ID on a rejected submission.
    $token = bin2hex(random_bytes(16));
    csrf();
    ?>
    <input type="hidden" name="action" value="<?=h($action)?>">
    <input type="hidden" name="request" value="<?=$token?>">
    <input type="hidden" name="signature" value="<?=enquirySignature($token,$action)?>">
    <label hidden aria-hidden="true">Leave this field blank<input name="company_website" tabindex="-1" autocomplete="off"></label>
    <?php
}

function clientAddress(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (getenv('UMRAH_TRUST_EDGE') === '1') {
        // Only for private origins behind our HAProxy, which overwrites this header.
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if (filter_var($forwarded,FILTER_VALIDATE_IP)) $ip = $forwarded;
    }
    return $ip;
}

function verifyEnquiry(string $action): void {
    checkLimit('enquiry:'.clientAddress());
    $fields = ['action','request','csrf','signature','company_website','name','email','phone','consent','message'];
    $extra = match ($action) {
        'contact' => [],
        'enquiry' => ['airport','destination','package','category','adults','children','infants','makkah',
            'madinah','hotel','room','visa','transport','budget','date'],
        'personal-enquiry' => ['airport','destination','country','dates','adults','children','hotel','budget','reply','services'],
    };
    if (array_diff(array_keys($_POST), $fields, $extra) || post('company_website') !== ''
        || !preg_match('/^[a-f0-9]{32}$/D',post('request'))
        || ($action === 'enquiry' && (post('package') !== get('package') || post('category') !== get('category')))
        || !hash_equals(enquirySignature(post('request'),$action),post('signature'))) {
        http_response_code(403);
        throw new InvalidArgumentException('This request could not be verified. Please reload the form and try again.');
    }
}
