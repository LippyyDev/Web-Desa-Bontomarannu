<?php

namespace App\Libraries;

use RuntimeException;

/**
 * Enkripsi data pribadi (data warga & NIK di profil akun).
 *
 * Semua kunci diturunkan dari `encryption.key` di .env.
 * PENTING: kalau kunci itu hilang atau diganti, data terenkripsi tidak bisa dibaca lagi.
 */
class DataCipher
{
    private const PREFIX = 'enc:v1:';

    public function encrypt(string $plain): string
    {
        $this->masterKey();

        return self::PREFIX . base64_encode(service('encrypter')->encrypt($plain));
    }

    /**
     * Nilai tanpa awalan dianggap data lama yang belum terenkripsi.
     */
    public function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, self::PREFIX)) {
            return $stored;
        }

        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false) {
            throw new RuntimeException('Data terenkripsi rusak.');
        }

        $this->masterKey();

        return service('encrypter')->decrypt($raw);
    }

    /**
     * Sidik jari tetap untuk mencari nilai terenkripsi (NIK, No KK) tanpa mendekripsi.
     */
    public function hash(string $value): string
    {
        return hash_hmac('sha256', trim($value), $this->deriveKey('blind-index'));
    }

    public function deriveKey(string $purpose): string
    {
        return hash_hmac('sha256', $purpose, $this->masterKey(), true);
    }

    private function masterKey(): string
    {
        $key = config('Encryption')->key;
        if ($key === '') {
            throw new RuntimeException('encryption.key belum diisi di .env');
        }

        return $key;
    }
}
