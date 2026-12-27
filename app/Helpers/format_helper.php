<?php

if (!function_exists('teks_polos')) {
    /**
     * HTML dari editor (Quill) menjadi teks biasa untuk kutipan.
     * Entitas seperti &amp; dan &nbsp; diterjemahkan, sehingga hasilnya
     * WAJIB di-escape lagi saat ditampilkan.
     */
    function teks_polos(?string $html): string
    {
        return html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('tanggal_indo')) {
    /**
     * Sama seperti date(), tetapi nama hari dan bulan berbahasa Indonesia.
     */
    function tanggal_indo(string $format, ?int $timestamp = null): string
    {
        // strtr mencocokkan kunci terpanjang lebih dulu, jadi "December" tidak terpotong oleh "Dec".
        return strtr(date($format, $timestamp ?? time()), [
            'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April',
            'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus',
            'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember',
            'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des',
            'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis',
            'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu',
            'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab', 'Sun' => 'Min',
        ]);
    }
}
