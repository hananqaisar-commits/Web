<?php

const PRIVATE_ENQUIRY_PREFIX = 'private:v1:';

function privateEnquiryKey(): ?string {
    global $cfg;
    $hex = $cfg['personal_enquiry_key'] ?? '';
    if (!extension_loaded('sodium') || !is_string($hex) || !preg_match('/^[0-9a-f]{64}$/iD', $hex)) return null;
    return hex2bin($hex);
}

function encryptPrivateEnquiry(array $payload, string $reference, #[SensitiveParameter] string $key): string {
    $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
    $message = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    return PRIVATE_ENQUIRY_PREFIX.base64_encode($nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(
        $message, PRIVATE_ENQUIRY_PREFIX.$reference, $nonce, $key
    ));
}

function decryptPrivateEnquiry(string $record, string $reference): ?array {
    $key = privateEnquiryKey();
    if ($key === null || !str_starts_with($record, PRIVATE_ENQUIRY_PREFIX)) return null;
    $data = base64_decode(substr($record, strlen(PRIVATE_ENQUIRY_PREFIX)), true);
    $nonceSize = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
    if ($data === false || strlen($data) < $nonceSize + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_ABYTES) return null;
    $message = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(
        substr($data, $nonceSize), PRIVATE_ENQUIRY_PREFIX.$reference, substr($data, 0, $nonceSize), $key
    );
    if ($message === false) return null;
    $payload = json_decode($message, true);
    return is_array($payload) ? $payload : null;
}
