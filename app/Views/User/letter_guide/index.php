<?= $this->extend('User/layout') ?>

<?= $this->section('content') ?>
<div class="mb-4 mt-2 d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
    <div>
        <div class="text-uppercase fw-semibold mb-2" style="font-size: 0.75rem; letter-spacing: 2px; color: #64748b;">
            <span style="display: inline-block; width: 24px; height: 2px; background-color: #cbd5e1; margin-bottom: 4px; margin-right: 8px;"></span>
            LAYANAN SURAT
        </div>
        <h2 class="fw-bold text-dark mb-2" style="font-size: 2.2rem; letter-spacing: -0.5px;">
            Panduan <span style="color: #15803d;">Surat</span>
        </h2>
        <p class="text-muted fs-6 mb-0" style="max-width: 600px;">Penjelasan tiap jenis surat, kapan dipakai, dan lampiran yang perlu disiapkan.</p>
    </div>
</div>

<?= view('Components/letter_guide', ['umum' => $umum, 'jenis' => $jenis, 'canApply' => true]) ?>
<?= $this->endSection() ?>
