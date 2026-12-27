<?php

require __DIR__.'/../axxis-travel/app/private-enquiry.php';

function expect(bool $condition, string $failure): void {
    if (!$condition) throw new RuntimeException($failure);
}

if (!extension_loaded('sodium')) throw new RuntimeException('The Sodium extension is required for this test.');

$cfg = ['personal_enquiry_key'=>bin2hex(sodium_crypto_aead_xchacha20poly1305_ietf_keygen())];
$key = privateEnquiryKey();
$reference = 'example-ref-1';
$payload = [
    'name'=>'Test Traveller',
    'email'=>'test@example.invalid',
    'phone'=>'+44 7700 900123',
    'details'=>['Additional requirements'=>'Private test message'],
];
$sealed = encryptPrivateEnquiry($payload, $reference, $key);
expect(str_starts_with($sealed, PRIVATE_ENQUIRY_PREFIX), 'Encrypted enquiries must carry the format version.');
expect(!str_contains($sealed, $payload['email']), 'The stored record exposed the email address.');
expect(decryptPrivateEnquiry($sealed, $reference) === $payload, 'The enquiry could not be read back.');
expect(encryptPrivateEnquiry($payload, $reference, $key) !== $sealed, 'The nonce was reused.');
expect(decryptPrivateEnquiry($sealed, 'example-ref-2') === null, 'The record was accepted under a different reference.');

$bytes = base64_decode(substr($sealed, strlen(PRIVATE_ENQUIRY_PREFIX)), true);
$last = strlen($bytes) - 1;
$bytes[$last] = chr(ord($bytes[$last]) ^ 1);
expect(decryptPrivateEnquiry(PRIVATE_ENQUIRY_PREFIX.base64_encode($bytes), $reference) === null, 'Modified ciphertext was accepted.');

$cfg['personal_enquiry_key'] = 'invalid';
expect(privateEnquiryKey() === null, 'An invalid key was accepted.');
expect(decryptPrivateEnquiry($sealed, $reference) === null, 'A record was opened without a valid key.');
echo "Private enquiry encryption and integrity checks passed.\n";
