<?php

$kode  = isset($code) ? (int) $code : 500;
$judul = 'Sedang ada gangguan';
$pesan = 'Maaf, terjadi kesalahan di server. Silakan coba beberapa saat lagi. Jika terus berulang, hubungi kantor desa.';
$utama = 'ulang';

include __DIR__ . '/_halaman.php';
