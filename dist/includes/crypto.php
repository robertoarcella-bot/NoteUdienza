<?php
/**
 * Funzioni di crittografia per Note di Udienza.
 * Usa AES-256-GCM con il codice nota come base per la chiave.
 */

function hashCode(string $code): string {
    return hash('sha256', $code);
}

function deriveKey(string $code): string {
    return hash('sha256', $code . ENCRYPTION_KEY, true);
}

function encryptContent(string $plaintext, string $code): string {
    if ($plaintext === '') return '';
    $key = deriveKey($code);
    $iv = random_bytes(12);
    $encrypted = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $encrypted);
}

function decryptContent(string $ciphertext, string $code): string {
    if ($ciphertext === '') return '';
    $key = deriveKey($code);
    $data = base64_decode($ciphertext);
    if ($data === false || strlen($data) < 28) return '';
    $iv = substr($data, 0, 12);
    $tag = substr($data, 12, 16);
    $encrypted = substr($data, 28);
    $decrypted = openssl_decrypt($encrypted, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $decrypted !== false ? $decrypted : '';
}

function generateCode(int $length = 12): string {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $code = '';
    $bytes = random_bytes($length);
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[ord($bytes[$i]) % strlen($chars)];
    }
    return $code;
}
