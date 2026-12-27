<?php

/**
 * upload_helper.php
 *
 * Reusable helpers untuk validasi file upload dan URL eksternal.
 * Load di controller dengan: helper('upload');
 *
 * Fungsi tersedia:
 *   - validate_image_upload()        → hanya JPG/JPEG/PNG (untuk foto profil, galeri, dll)
 *   - validate_letter_attachment()   → PDF, Word, JPG/JPEG/PNG (untuk lampiran surat)
 *   - validate_youtube_url()         → URL YouTube saja (untuk field video link galeri & berita)
 *   - validate_maps_url()            → URL Google Maps saja (untuk embed peta desa)
 *   - normalize_maps_url()           → ambil URL Google Maps yang aman dari input pengguna
 *   - safe_embed_url()               → saring src <iframe> dari database (hanya http/https)
 *
 * @see CLAUDE.md §13.1 — File Upload Validation Helper
 */

if (!function_exists('validate_image_upload')) {
    /**
     * Validasi file gambar yang diupload (JPG/JPEG/PNG, maks 1MB).
     *
     * Melakukan 4 layer validasi:
     *   1. Extension whitelist  (jpg, jpeg, png)
     *   2. MIME type check      (image/jpeg, image/png)
     *   3. File size            (≤ 1MB)
     *   4. Magic bytes          (FF D8 FF untuk JPEG, 89 50 4E 47 untuk PNG)
     *
     * @param \CodeIgniter\HTTP\Files\UploadedFile $file      File yang diupload
     * @param int                                  $maxBytes  Batas ukuran dalam bytes (default 1MB)
     *
     * @return string|null  null jika valid, string pesan error jika tidak valid
     */
    function validate_image_upload(\CodeIgniter\HTTP\Files\UploadedFile $file, int $maxBytes = 1048576): ?string
    {
        $allowedExts  = ['jpg', 'jpeg', 'png'];
        $allowedMimes = ['image/jpeg', 'image/png'];

        // Layer 1: Extension whitelist
        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, $allowedExts, true)) {
            return 'Format tidak didukung. Hanya JPG/JPEG/PNG.';
        }

        // Layer 2: MIME type
        $mime = $file->getMimeType();
        if (!in_array($mime, $allowedMimes, true)) {
            return 'Tipe file tidak valid.';
        }

        // Layer 3: File size
        if ($file->getSize() > $maxBytes) {
            $limitMb = round($maxBytes / 1048576, 1);
            return "Ukuran file melebihi batas {$limitMb}MB.";
        }

        // Layer 4: Magic bytes — cegah file berbahaya yang rename extension-nya
        $tempPath = $file->getTempName();
        if ($tempPath && is_file($tempPath)) {
            $handle = fopen($tempPath, 'rb');
            if ($handle) {
                $header = fread($handle, 4);
                fclose($handle);

                $isJpeg = (substr($header, 0, 3) === "\xFF\xD8\xFF");
                $isPng  = (substr($header, 0, 4) === "\x89PNG");
                if (!$isJpeg && !$isPng) {
                    return 'Header file tidak valid (bukan JPEG/PNG asli).';
                }
            }
        }

        return null;
    }
}

if (!function_exists('validate_excel_upload')) {
    /**
     * Validasi file Excel (.xlsx) untuk import, maks 2MB.
     *
     * File tidak pernah disimpan di server; hanya dibaca dari lokasi sementara.
     *
     * @return string|null  null jika valid, string pesan error jika tidak valid
     */
    function validate_excel_upload(\CodeIgniter\HTTP\Files\UploadedFile $file, int $maxBytes = 2097152): ?string
    {
        if (strtolower($file->getClientExtension()) !== 'xlsx') {
            return 'Format tidak didukung. Gunakan file .xlsx.';
        }

        if ($file->getSize() > $maxBytes) {
            return 'Ukuran file melebihi batas ' . round($maxBytes / 1048576, 1) . 'MB.';
        }

        $allowedMimes = [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/octet-stream',
        ];
        if (!in_array($file->getMimeType(), $allowedMimes, true)) {
            return 'Tipe file tidak valid.';
        }

        $path = $file->getTempName();
        if (file_get_contents($path, false, null, 0, 4) !== "PK\x03\x04") {
            return 'Header file tidak valid (bukan file Excel asli).';
        }

        // Isi arsip: harus workbook Excel, tanpa macro, dan tidak "mengembang" berlebihan (zip bomb).
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return 'File Excel rusak.';
        }
        $unpacked = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $unpacked += $zip->statIndex($i)['size'] ?? 0;
        }
        $isWorkbook = $zip->locateName('xl/workbook.xml') !== false;
        $hasMacro   = $zip->locateName('xl/vbaProject.bin') !== false;
        $zip->close();

        if (!$isWorkbook || $hasMacro) {
            return 'File bukan workbook Excel yang diperbolehkan.';
        }
        if ($unpacked > 50 * 1048576) {
            return 'Isi file terlalu besar.';
        }

        return null;
    }
}

if (!function_exists('validate_letter_attachment')) {
    /**
     * Validasi file lampiran surat (PDF, Word, JPG/JPEG/PNG, maks 1MB per file).
     *
     * Melakukan 3 layer validasi:
     *   1. Extension whitelist  (pdf, doc, docx, jpg, jpeg, png)
     *   2. MIME type check      (sesuai ekstensi yang diizinkan)
     *   3. File size            (≤ 1MB per file)
     *
     * Catatan: magic bytes tidak dilakukan untuk PDF/Word karena formatnya kompleks;
     *          MIME type server-side sudah cukup untuk dokumen.
     *
     * @param \CodeIgniter\HTTP\Files\UploadedFile $file     File yang diupload
     * @param int                                 $maxBytes Batas ukuran dalam bytes (default 1MB)
     *
     * @return string|null  null jika valid, string pesan error jika tidak valid
     */
    function validate_letter_attachment(\CodeIgniter\HTTP\Files\UploadedFile $file, int $maxBytes = 1048576): ?string
    {
        $allowedExts = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $allowedMimes = [
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
        ];

        // Layer 1: Extension whitelist
        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, $allowedExts, true)) {
            return 'Format tidak didukung. Hanya PDF, Word (.doc/.docx), JPG, JPEG, atau PNG.';
        }

        // Layer 2: MIME type check (server-side)
        $mime = $file->getMimeType();
        $expectedMime = $allowedMimes[$ext] ?? null;
        if ($expectedMime && $mime !== $expectedMime) {
            return 'Tipe file tidak sesuai dengan ekstensi. Pastikan file tidak diubah.';
        }

        // Layer 3: File size
        if ($file->getSize() > $maxBytes) {
            $limitMb = round($maxBytes / 1048576, 1);
            return "Ukuran file melebihi batas {$limitMb}MB.";
        }

        return null;
    }
}

if (!function_exists('validate_youtube_url')) {
    /**
     * Validasi URL YouTube yang diinput pengguna.
     *
     * Field ini bersifat OPSIONAL. Jika kosong, return null (valid).
     * Jika diisi, harus berupa URL YouTube yang valid.
     *
     * Format yang diterima:
     *   - https://www.youtube.com/watch?v=VIDEO_ID
     *   - https://youtu.be/VIDEO_ID
     *   - https://www.youtube.com/shorts/VIDEO_ID
     *   - https://www.youtube.com/embed/VIDEO_ID
     *
     * @param string|null $url Input dari form
     * @return string|null  null jika valid (atau kosong), string pesan error jika tidak valid
     */
    function validate_youtube_url(?string $url): ?string
    {
        if (!$url || trim($url) === '') {
            return null; // opsional — kosong = valid
        }

        $url    = trim($url);
        $parsed = parse_url($url);

        // Tanpa cek skema, "javascript://youtube.com/..." akan lolos dan jalan sebagai skrip.
        if (
            !$parsed
            || empty($parsed['host'])
            || !in_array(strtolower($parsed['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parsed['user'])
        ) {
            return 'URL tidak valid. Masukkan link YouTube yang benar.';
        }

        $host = strtolower($parsed['host']);
        $path = $parsed['path'] ?? '';

        // Format: youtu.be/<VIDEO_ID>
        if ($host === 'youtu.be' || $host === 'www.youtu.be') {
            $id = ltrim($path, '/');
            if ($id !== '' && preg_match('/^[a-zA-Z0-9_\-]{1,20}$/', $id)) {
                return null; // valid
            }
            return 'Link YouTube tidak valid. Format: https://youtu.be/VIDEO_ID';
        }

        // Format: youtube.com/watch?v=, /shorts/, /embed/
        if ($host === 'youtube.com' || $host === 'www.youtube.com') {
            // /watch?v=VIDEO_ID
            if (str_starts_with($path, '/watch')) {
                parse_str($parsed['query'] ?? '', $query);
                if (is_string($query['v'] ?? null) && preg_match('/^[a-zA-Z0-9_\-]{1,20}$/', $query['v'])) {
                    return null; // valid
                }
            }
            // /shorts/VIDEO_ID
            if (preg_match('#^/shorts/([a-zA-Z0-9_\-]{1,20})#', $path)) {
                return null; // valid
            }
            // /embed/VIDEO_ID
            if (preg_match('#^/embed/([a-zA-Z0-9_\-]{1,20})#', $path)) {
                return null; // valid
            }
            return 'Link YouTube tidak valid. Gunakan format: youtube.com/watch?v=..., youtu.be/..., atau /shorts/...';
        }

        return 'Hanya link YouTube yang diperbolehkan (youtube.com atau youtu.be).';
    }
}

if (!function_exists('validate_maps_url')) {
    /**
     * Validasi URL Google Maps yang diinput pengguna.
     *
     * Field ini bersifat OPSIONAL. Jika kosong, return null (valid).
     * Jika diisi, harus mengandung salah satu pola domain Google Maps.
     *
     * Pola yang diterima (lihat normalize_maps_url()):
     *   - maps.app.goo.gl/...     (link share pendek)
     *   - goo.gl/maps/...         (link share lama)
     *   - google.com/maps/...     (URL lengkap)
     *   - maps.google.com/...     (URL embed/lama)
     *
     * @param string|null $url Input dari form
     * @return string|null  null jika valid (atau kosong), string pesan error jika tidak valid
     */
    function validate_maps_url(?string $url): ?string
    {
        if (!$url || trim($url) === '') {
            return null; // opsional — kosong = valid
        }

        if (normalize_maps_url($url) !== null) {
            return null;
        }

        return 'Link Google Maps tidak valid. Gunakan link dari Google Maps (maps.app.goo.gl, google.com/maps, dsb.).';
    }
}

if (!function_exists('normalize_maps_url')) {
    /**
     * Ubah input pengguna (link atau kode <iframe>) menjadi URL Google Maps yang aman.
     *
     * Yang dicek adalah skema dan host hasil parse_url(), bukan sekadar "mengandung teks
     * google.com/maps" — cara lama itu meloloskan URL javascript: dan alamat server lain.
     *
     * @return string|null  URL lengkap (http/https) jika host-nya Google Maps, selain itu null
     */
    function normalize_maps_url(?string $input): ?string
    {
        $url = trim((string) $input);

        if (preg_match('/<iframe[^>]*\ssrc\s*=\s*["\']([^"\']+)["\']/i', $url, $match)) {
            $url = html_entity_decode(trim($match[1]));
        }

        // Spasi, karakter kontrol, < > dan \ tidak pernah ada di link Maps yang sah.
        if ($url === '' || preg_match('/[\x00-\x20<>\\\\]/', $url)) {
            return null;
        }

        // Link tanpa skema (mis. "maps.app.goo.gl/abc") dianggap https.
        if (!preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        $parts = parse_url($url);
        if (
            $parts === false
            || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
        ) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        if (in_array($host, ['maps.app.goo.gl', 'maps.google.com'], true)) {
            return $url;
        }

        $isMapsPath = str_starts_with($parts['path'] ?? '', '/maps');

        return $isMapsPath && in_array($host, ['goo.gl', 'google.com', 'www.google.com'], true) ? $url : null;
    }
}

if (!function_exists('safe_embed_url')) {
    /**
     * Pakai untuk setiap src <iframe> yang berasal dari database.
     * esc() tidak memblokir "javascript:", jadi skema harus dicek sebelum ditampilkan.
     *
     * @return string  URL apa adanya jika http/https, selain itu string kosong
     */
    function safe_embed_url(?string $url): string
    {
        $url = trim((string) $url);

        return preg_match('#^(https?:)?//#i', $url) ? $url : '';
    }
}

if (!function_exists('youtube_embed_url')) {
    /**
     * Alamat embed untuk <iframe>, selalu dibentuk ulang dari ID video.
     * Kembalikan '' jika bukan video YouTube, termasuk untuk data lama yang sudah tersimpan.
     */
    function youtube_embed_url(?string $url): string
    {
        $parsed = parse_url(trim((string) $url));
        $host   = strtolower($parsed['host'] ?? '');
        $path   = $parsed['path'] ?? '';
        $id     = '';

        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $id = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            parse_str($parsed['query'] ?? '', $query);
            if (is_string($query['v'] ?? null)) {
                $id = $query['v'];
            } elseif (preg_match('#^/(?:shorts|embed)/([^/]+)#', $path, $match)) {
                $id = $match[1];
            }
        }

        return preg_match('/^[a-zA-Z0-9_\-]{1,20}$/', $id) ? 'https://www.youtube.com/embed/' . $id : '';
    }
}

if (!function_exists('hapus_berkas_upload')) {
    /**
     * Hapus satu berkas unggahan. Hanya path di dalam uploads/ yang disentuh,
     * sehingga gambar bawaan di assets/ tidak mungkin ikut terhapus.
     */
    function hapus_berkas_upload(?string $relativePath): void
    {
        $relativePath = ltrim((string) $relativePath, '/');
        if (!str_starts_with($relativePath, 'uploads/') || str_contains($relativePath, '..')) {
            return;
        }

        $file = FCPATH . $relativePath;
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
