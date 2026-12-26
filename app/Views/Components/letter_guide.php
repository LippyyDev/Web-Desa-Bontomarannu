<?php
/**
 * Isi halaman Panduan Surat, dipakai bersama oleh User, Staff, dan Admin.
 * Tata letak ala formulir resmi: label di kiri, isi di kanan, tanpa ikon, satu warna hijau.
 *
 * @var array     $umum     Ketentuan umum (LetterGuide::umum())
 * @var array     $jenis    Daftar jenis surat (LetterGuide::jenisSurat())
 * @var bool|null $canApply Tampilkan tombol "Ajukan surat ini" (hanya role user)
 */
$canApply = $canApply ?? false;
?>
<style>
html { scroll-behavior: smooth; }

/* Ketentuan umum: satu panel, tiga kolom dipisah garis */
.lg-intro { display: grid; grid-template-columns: repeat(3, 1fr); background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
.lg-intro > div { padding: 22px 26px; }
.lg-intro > div + div { border-left: 1px solid #e2e8f0; }
.lg-label { font-size: .72rem; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #15803d; }
.lg-intro h6 { margin: 0 0 8px; font-weight: 700; color: #0f172a; }
.lg-intro p { margin: 0; font-size: .92rem; color: #475569; line-height: 1.6; }

/* Tautan lompat */
.lg-jump { display: flex; flex-wrap: wrap; gap: 6px 22px; padding: 18px 2px; }
.lg-jump a { color: #334155; text-decoration: none; font-weight: 500; padding-bottom: 2px; border-bottom: 2px solid transparent; }
.lg-jump a:hover { color: #15803d; border-bottom-color: #15803d; }

/* Kartu surat */
.lg-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; scroll-margin-top: 90px; }
.lg-head { background: #14532d; color: #fff; padding: 22px 28px; }
.lg-head .lg-label { color: #86efac; }
.lg-head h3 { margin: 4px 0 0; font-weight: 700; font-size: 1.45rem; }

.lg-rows { margin: 0; }
.lg-row { display: grid; grid-template-columns: 220px 1fr; gap: 0 28px; padding: 20px 28px; border-top: 1px solid #eef2f7; }
.lg-row:first-child { border-top: 0; }
.lg-row dt { font-size: .78rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #15803d; padding-top: 3px; }
.lg-row dd { margin: 0; color: #334155; line-height: 1.65; }

.lg-ruled, .lg-steps { list-style: none; margin: 0; padding: 0; }
.lg-ruled li { position: relative; padding: 6px 0 6px 20px; }
.lg-ruled li + li { border-top: 1px solid #f1f5f9; }
.lg-ruled li::before { content: ""; position: absolute; left: 2px; top: 15px; width: 7px; height: 7px; background: #15803d; border-radius: 1px; }
.lg-steps { counter-reset: step; }
.lg-steps li { counter-increment: step; position: relative; padding: 6px 0 6px 34px; }
.lg-steps li + li { border-top: 1px solid #f1f5f9; }
.lg-steps li::before { content: counter(step); position: absolute; left: 0; top: 6px; font-weight: 700; color: #15803d; width: 22px; text-align: right; }

.lg-tail { display: flex; justify-content: flex-end; padding: 16px 28px; background: #f8fafc; border-top: 1px solid #eef2f7; }

@media (max-width: 991.98px) {
    .lg-intro { grid-template-columns: 1fr; }
    .lg-intro > div + div { border-left: 0; border-top: 1px solid #e2e8f0; }
}
@media (max-width: 767.98px) {
    .lg-row { grid-template-columns: 1fr; padding: 18px 20px; }
    .lg-row dt { margin-bottom: 6px; padding-top: 0; }
    .lg-head, .lg-tail { padding-left: 20px; padding-right: 20px; }
}
</style>

<div class="lg-label mb-2">Berlaku untuk semua jenis surat</div>
<div class="lg-intro">
    <?php foreach ($umum as $item): ?>
        <div>
            <h6><?= esc($item['judul']) ?></h6>
            <p><?= esc($item['isi']) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<nav class="lg-jump" aria-label="Daftar jenis surat">
    <?php foreach ($jenis as $item): ?>
        <a href="#<?= esc($item['slug']) ?>"><?= esc($item['nama']) ?></a>
    <?php endforeach; ?>
</nav>

<div class="d-flex flex-column gap-4 mb-4">
    <?php foreach ($jenis as $i => $item): ?>
        <article class="lg-card" id="<?= esc($item['slug']) ?>">
            <header class="lg-head">
                <div class="lg-label">Jenis surat <?= $i + 1 ?></div>
                <h3>Surat <?= esc($item['nama']) ?></h3>
            </header>

            <dl class="lg-rows">
                <div class="lg-row">
                    <dt>Apa itu</dt>
                    <dd><?= esc($item['apa']) ?></dd>
                </div>

                <div class="lg-row">
                    <dt>Kapan digunakan</dt>
                    <dd>
                        <ul class="lg-ruled">
                            <?php foreach ($item['kapan'] as $row): ?>
                                <li><?= esc($row) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </dd>
                </div>

                <div class="lg-row">
                    <dt>Lampiran yang disiapkan</dt>
                    <dd>
                        <ul class="lg-ruled">
                            <?php foreach ($item['syarat'] as $row): ?>
                                <li><?= esc($row) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </dd>
                </div>

                <div class="lg-row">
                    <dt>Cara mengajukan</dt>
                    <dd>
                        <ol class="lg-steps">
                            <li>Buka menu <strong>Surat</strong>, lalu klik <strong>Buat Surat</strong>.</li>
                            <li>Pilih jenis surat <strong><?= esc($item['nama']) ?></strong>.</li>
                            <li>
                                Isi <strong>Judul/Perihal</strong><?php if (!empty($item['isian'])): ?>
                                    dan data khusus surat ini: <?= esc(implode(', ', array_map('mb_strtolower', $item['isian']))) ?><?php endif; ?>.
                            </li>
                            <li>Unggah lampiran sesuai persyaratan.</li>
                            <li>Klik <strong>Kirim Surat</strong>, lalu pantau statusnya di menu <strong>Surat</strong> dan <strong>Notifikasi</strong>.</li>
                        </ol>
                    </dd>
                </div>

                <?php if (!empty($item['catatan'])): ?>
                    <div class="lg-row">
                        <dt>Catatan</dt>
                        <dd><?= esc($item['catatan']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <?php if ($canApply): ?>
                <footer class="lg-tail">
                    <a href="<?= base_url('/user/surat/buat?tipe=' . rawurlencode($item['nama'])) ?>" class="btn btn-success">
                        Ajukan Surat <?= esc($item['nama']) ?>
                    </a>
                </footer>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
