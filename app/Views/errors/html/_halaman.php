<?php
/**
 * Templat halaman error untuk pengunjung.
 * Sengaja berdiri sendiri (tanpa database, tanpa layout, logo ditanam langsung)
 * supaya tetap tampil walau bagian lain dari situs sedang bermasalah.
 *
 * Variabel dari berkas pemanggil:
 *   $kode  (int)    nomor status
 *   $judul (string)
 *   $pesan (string)
 *   $utama (string) tombol utama: 'beranda', 'kembali', atau 'ulang'
 */
$beranda  = rtrim((string) config('App')->baseURL, '/') . '/';
$logoFile = FCPATH . 'assets/img/logo.webp';
$logo     = is_file($logoFile) ? 'data:image/webp;base64,' . base64_encode((string) file_get_contents($logoFile)) : '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= esc($kode . ' - ' . $judul) ?> | Desa Bonto Marannu</title>
    <link rel="icon" href="<?= esc($beranda, 'attr') ?>favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            font-family: "Poppins", "Segoe UI", system-ui, -apple-system, sans-serif;
            color: #111827;
            background-color: #f8fafc;
            background-image:
                linear-gradient(to right, rgba(203, 213, 225, .35) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(203, 213, 225, .35) 1px, transparent 1px);
            background-size: 48px 48px;
        }
        main {
            width: 100%;
            max-width: 480px;
            padding: 36px 28px 28px;
            text-align: center;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-top: 5px solid #2e7d32;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(17, 24, 39, .08);
        }
        .logo { display: block; height: 96px; width: auto; margin: 0 auto 16px; }
        .kode { margin: 0; font-size: 72px; font-weight: 700; line-height: 1; color: #2e7d32; }
        h1 { margin: 12px 0 8px; font-size: 22px; font-weight: 600; }
        p { margin: 0; font-size: 15px; line-height: 1.6; color: #475569; }
        .aksi { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 24px; }
        .tombol {
            flex: 1 1 120px;
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            font: inherit;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            color: #166534;
            background: #fff;
            border: 1px solid #2e7d32;
            border-radius: 10px;
        }
        .tombol:hover { background: #f0fdf4; }
        .tombol.utama { order: -1; color: #fff; background: #2e7d32; }
        .tombol.utama:hover { background: #166534; }
        .tombol:focus-visible { outline: 3px solid #86efac; outline-offset: 2px; }
        .tombol[hidden] { display: none; }
        @media (max-width: 420px) { .tombol { flex-basis: 100%; } }
        footer { margin-top: 24px; padding-top: 16px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <main>
        <?php if ($logo !== '') : ?>
            <img class="logo" src="<?= $logo ?>" alt="Lambang Kabupaten Bantaeng">
        <?php endif; ?>
        <p class="kode"><?= esc($kode) ?></p>
        <h1><?= esc($judul) ?></h1>
        <p><?= esc($pesan) ?></p>

        <div class="aksi">
            <?php if ($utama === 'ulang') : ?>
                <button type="button" class="tombol utama" onclick="location.reload()">Coba Lagi</button>
            <?php endif; ?>
            <button type="button" class="tombol<?= $utama === 'kembali' ? ' utama' : '' ?>" id="tombolKembali" onclick="history.back()">Kembali</button>
            <a class="tombol<?= $utama === 'beranda' ? ' utama' : '' ?>" href="<?= esc($beranda, 'attr') ?>">Ke Beranda</a>
        </div>

        <footer>Desa Bonto Marannu, Kecamatan Uluere, Kabupaten Bantaeng</footer>
    </main>
    <script>
        // Tab yang baru dibuka tidak punya halaman sebelumnya.
        if (history.length < 2) document.getElementById('tombolKembali').hidden = true;
    </script>
</body>
</html>
