<?php
// Bind a fresh form to this session and action without requiring JavaScript.
// The same token is valid on retries so the lead reference remains idempotent.
function enquirySignature(string $nonce, string $action): string {
    return hash_hmac('sha256', $action.':'.$nonce, $_SESSION['csrf']);
}

function enquiryFields(string $action): void {
    global $error;
    $token = $error ? post('request') : '';
    if (!preg_match('/^[a-f0-9]{32}$/D',$token)) $token = bin2hex(random_bytes(16));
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
    global $upgraded;
    if ($upgraded) checkLimit('enquiry:'.clientAddress());
    if (post('company_website') !== '' || !hash_equals(enquirySignature(post('request'),$action),post('signature'))) {
        http_response_code(403);
        throw new InvalidArgumentException('This request could not be verified. Please reload the form and try again.');
    }
}
