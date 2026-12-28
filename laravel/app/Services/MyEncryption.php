<?php

namespace App\Services;

class MyEncryption
{
    private string $key;

    public function __construct()
    {
        $key = config('encryption.php');

        if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/i', $key)) {
            throw new \RuntimeException('Encryption key non valida');
        }

        $this->key = hex2bin($key);
    }

    public function encrypt(string $plaintext): string
    {
        $iv = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($ciphertext === false) {
            throw new \RuntimeException('Encryption failed');
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $encrypted): string
    {
        $data = base64_decode($encrypted, true);

        if ($data === false || strlen($data) < 28) {
            throw new \RuntimeException('Dati cifrati non validi');
        }

        $iv = substr($data, 0, 12);
        $tag = substr($data, 12, 16);
        $ciphertext = substr($data, 28);

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $this->key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new \RuntimeException('Decryption failed: dati alterati o chiave errata');
        }

        return $plaintext;
    }
}
