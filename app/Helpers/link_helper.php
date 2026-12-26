<?php

if (!function_exists('safe_url')) {
    /**
     * Hanya alamat web biasa yang boleh menjadi tautan. Skema lain (javascript:, data:,
     * dan sejenisnya) ditolak dengan mengembalikan string kosong. Alamat tanpa skema,
     * misalnya "facebook.com/desa", dianggap https.
     */
    function safe_url(?string $url): string
    {
        $url = trim((string) $url);

        // Karakter kendali diabaikan browser saat membaca skema, jadi langsung ditolak.
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return '';
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)) {
            return '';
        }

        return 'https://' . ltrim($url, '/');
    }
}
