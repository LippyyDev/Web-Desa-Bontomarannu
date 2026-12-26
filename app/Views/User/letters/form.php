<?= $this->extend('User/layout') ?>

<?= $this->section('content') ?>
<?php
if (!function_exists('getFileIcon')) {
    function getFileIcon(string $filename): string {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($ext, ['pdf'])) return 'bi-file-earmark-pdf text-danger';
        if (in_array($ext, ['doc', 'docx'])) return 'bi-file-earmark-word text-primary';
        if (in_array($ext, ['xls', 'xlsx'])) return 'bi-file-earmark-excel text-success';
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) return 'bi-file-image text-info';
        return 'bi-file-earmark text-secondary';
    }
}
if (!function_exists('truncateFilename')) {
    function truncateFilename(string $filename, int $maxLength = 35): string {
        if (strlen($filename) <= $maxLength) return $filename;
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $keep = $maxLength - strlen($ext) - 4;
        return substr($name, 0, $keep > 0 ? $keep : 15) . '....' . $ext;
    }
}
?>
<?php
// Cek apakah profil belum lengkap — dari controller (GET) atau dari flash setelah POST diblok
$profileIncomplete = $profileIncomplete ?? false;
$missingFields     = $missingFields ?? [];
// Flash dari store() yang diblok
if (session()->getFlashdata('profile_incomplete')) {
    $profileIncomplete = true;
    $missingFields     = session()->getFlashdata('missing_fields') ?: [];
}
?>

<div class="mb-4 mt-2 d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
    <div>
        <div class="text-uppercase fw-semibold mb-2" style="font-size: 0.75rem; letter-spacing: 2px; color: #64748b;">
            <span style="display: inline-block; width: 24px; height: 2px; background-color: #cbd5e1; margin-bottom: 4px; margin-right: 8px;"></span>
            LAYANAN SURAT
        </div>
        <h2 class="fw-bold text-dark mb-2" style="font-size: 2.2rem; letter-spacing: -0.5px;">
            <?= isset($letter) ? 'Edit <span style="color: #15803d;">Surat</span>' : 'Buat <span style="color: #15803d;">Surat Baru</span>' ?>
        </h2>
        <p class="text-muted fs-6 mb-0" style="max-width: 600px;">Lengkapi detail surat yang akan dikirim ke staf desa.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('/user/surat') ?>" class="btn btn-outline-success">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
</div>


<div class="card">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" action="<?= isset($letter) ? base_url('/user/surat/' . $letter['id']) : base_url('/user/surat') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Judul / Perihal</label>
                <input type="text" class="form-control" name="judul_perihal" id="judulInput"
                       value="<?= set_value('judul_perihal', $letter['judul_perihal'] ?? '') ?>"
                       maxlength="200" required>
                <div class="d-flex justify-content-end">
                    <div class="form-text text-muted"><span id="judulCount">0</span>/200</div>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Jenis / Tipe Surat</label>
                <select class="form-select" name="tipe_surat" required>
                    <option value="">Pilih jenis surat</option>
                    <option value="Keterangan Usaha" <?= set_select('tipe_surat', 'Keterangan Usaha', (isset($letter['tipe_surat']) && $letter['tipe_surat'] === 'Keterangan Usaha')) ?>>Keterangan Usaha</option>
                    <option value="Keterangan Tidak Mampu" <?= set_select('tipe_surat', 'Keterangan Tidak Mampu', (isset($letter['tipe_surat']) && $letter['tipe_surat'] === 'Keterangan Tidak Mampu')) ?>>Keterangan Tidak Mampu</option>
                    <option value="Keterangan Belum Menikah" <?= set_select('tipe_surat', 'Keterangan Belum Menikah', (isset($letter['tipe_surat']) && $letter['tipe_surat'] === 'Keterangan Belum Menikah')) ?>>Keterangan Belum Menikah</option>
                    <option value="Keterangan Domisili" <?= set_select('tipe_surat', 'Keterangan Domisili', (isset($letter['tipe_surat']) && $letter['tipe_surat'] === 'Keterangan Domisili')) ?>>Keterangan Domisili</option>
                    <option value="Undangan" <?= set_select('tipe_surat', 'Undangan', (isset($letter['tipe_surat']) && $letter['tipe_surat'] === 'Undangan')) ?>>Undangan</option>
                    <option value="Lain Lain" <?= set_select('tipe_surat', 'Lain Lain', (isset($letter['tipe_surat']) && $letter['tipe_surat'] === 'Lain Lain')) ?>>Lain Lain</option>
                </select>
            </div>

            <!-- ============================================================
                 FIELD DINAMIS — Keterangan Usaha
            ============================================================ -->
            <div id="fieldKeteranganUsaha" style="display:none;">
                <div class="p-3 mb-3 rounded border">
                    <div class="fw-semibold mb-3" style="font-size:0.85rem; letter-spacing:0.5px;">
                        Informasi Usaha
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Usaha <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nama_usaha" id="namaUsahaInput"
                               value="<?= set_value('nama_usaha', $letter['nama_usaha'] ?? '') ?>"
                               maxlength="200" placeholder="Contoh: Toko Berkah Jaya">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tahun Berdiri <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="tahun_berdiri" id="tahunBerdiriInput"
                               value="<?= set_value('tahun_berdiri', $letter['tahun_berdiri'] ?? '') ?>"
                               min="1900" max="<?= date('Y') ?>" placeholder="Contoh: 2015">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Letak Dusun <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="letak_dusun" id="letakDusunInput"
                               value="<?= set_value('letak_dusun', $letter['letak_dusun'] ?? '') ?>"
                               maxlength="100" placeholder="Contoh: Dusun Latamba">
                    </div>
                </div>
            </div>

            <!-- ============================================================
                 FIELD DINAMIS — Keterangan Domisili
            ============================================================ -->
            <div id="fieldKeteranganDomisili" style="display:none;">
                <div class="p-3 mb-3 rounded border">
                    <div class="fw-semibold mb-3" style="font-size:0.85rem; letter-spacing:0.5px;">
                        Informasi Domisili
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Nama Dusun <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nama_dusun" id="namaDusunInput"
                               value="<?= set_value('nama_dusun', $letter['nama_dusun'] ?? '') ?>"
                               maxlength="100" placeholder="Contoh: Latamba">
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <?php $hasAttachments = !empty($attachments); ?>
                <label class="form-label" for="letterAttachments">Lampiran <?= $hasAttachments ? '' : '<span class="text-danger">*</span>' ?></label>
                <div class="form-text text-muted mt-0 mb-2">
                    <?= $hasAttachments
                        ? 'Lampiran yang sudah ada tetap dipakai. Tambahkan file baru jika perlu.'
                        : 'Wajib diunggah. Format PDF, Word, JPG, atau PNG, maksimal 1 MB per file.' ?>
                </div>

                <?php if (!empty($attachments)): ?>
                    <div class="mb-3 p-3 bg-light rounded border">
                        <div class="small fw-semibold text-muted mb-2">Lampiran saat ini</div>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($attachments as $att): 
                                $fileName = esc($att['original_name'] ?: basename($att['file_path']));
                            ?>
                                <div class="d-flex align-items-center justify-content-between p-2 border rounded bg-white" style="max-width: 100%;">
                                    <a href="<?= base_url('/user/surat/lampiran/' . $att['id']) ?>" target="_blank" class="d-flex align-items-center gap-2 text-decoration-none text-dark flex-grow-1 overflow-hidden" title="<?= $fileName ?>">
                                        <i class="bi <?= getFileIcon($fileName) ?> fs-5"></i>
                                        <span class="text-truncate"><?= truncateFilename($fileName, 45) ?></span>
                                    </a>
                                    <a href="#" class="btn btn-sm btn-outline-danger ms-2 btn-hapus-lampiran" data-url="<?= base_url('/user/surat/lampiran/' . $att['id'] . '/hapus') ?>" title="Hapus Lampiran">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <input type="file" class="form-control" name="attachments[]" id="letterAttachments" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" <?= $hasAttachments ? '' : 'required' ?>>
                <div id="attachmentPreviewList" class="mt-2 d-flex flex-column gap-2"></div>
            </div>
            <div class="mt-4">
                <button class="btn btn-success" type="submit" id="btnSubmitSurat">
                    <?= isset($letter) ? '<i class="bi bi-floppy me-1"></i> Update Surat' : '<i class="bi bi-send me-1"></i> Kirim Surat' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// -----------------------------------------------------------------------
// SweetAlert — intercept submit jika profil belum lengkap
// -----------------------------------------------------------------------
<?php if ($profileIncomplete): ?>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                icon             : 'error',
                title            : 'Profil Belum Lengkap',
                text             : 'Harap lengkapi data profil Anda terlebih dahulu sebelum mengirim surat.',
                timer            : 3000,
                timerProgressBar : true,
                showConfirmButton : false,
            });
        });
    }
});
<?php endif; ?>
</script>

<script>
// Pola karakter berbahaya
const DANGER_PATTERN_SURAT = /(javascript\s*:|vbscript\s*:|data\s*:|expression\s*\(|on\w+\s*=|<\s*script|\$\{|`[^`]*`|[<>])/i;

(function() {
    localStorage.removeItem('draft_surat');

    const judulInput    = document.getElementById('judulInput');
    const tipeSelect    = document.querySelector('select[name="tipe_surat"]');
    const judulCount    = document.getElementById('judulCount');
    const form          = document.querySelector('form');

    // -----------------------------------------------------------------------
    // Show / hide field dinamis berdasarkan tipe surat
    // -----------------------------------------------------------------------
    const fieldUsaha     = document.getElementById('fieldKeteranganUsaha');
    const fieldDomisili  = document.getElementById('fieldKeteranganDomisili');

    const namaUsahaInput    = document.getElementById('namaUsahaInput');
    const tahunBerdiriInput = document.getElementById('tahunBerdiriInput');
    const letakDusunInput   = document.getElementById('letakDusunInput');
    const namaDusunInput    = document.getElementById('namaDusunInput');

    function toggleDinamicFields(tipe) {
        // Reset semua
        if (fieldUsaha)    { fieldUsaha.style.display    = 'none'; }
        if (fieldDomisili) { fieldDomisili.style.display = 'none'; }

        // Reset required
        [namaUsahaInput, tahunBerdiriInput, letakDusunInput, namaDusunInput].forEach(el => {
            if (el) el.required = false;
        });

        if (tipe === 'Keterangan Usaha') {
            if (fieldUsaha) fieldUsaha.style.display = 'block';
            if (namaUsahaInput)    namaUsahaInput.required    = true;
            if (tahunBerdiriInput) tahunBerdiriInput.required  = true;
            if (letakDusunInput)   letakDusunInput.required    = true;
        } else if (tipe === 'Keterangan Domisili') {
            if (fieldDomisili) fieldDomisili.style.display = 'block';
            if (namaDusunInput) namaDusunInput.required = true;
        }
    }

    // Pilih jenis surat dari tautan Panduan Surat (?tipe=...), hanya jika belum ada pilihan
    <?php if (!isset($letter)): ?>
    if (tipeSelect && !tipeSelect.value) {
        const tipeParam = new URLSearchParams(window.location.search).get('tipe');
        if (tipeParam && Array.from(tipeSelect.options).some(o => o.value === tipeParam)) {
            tipeSelect.value = tipeParam;
        }
    }
    <?php endif; ?>

    // Inisialisasi saat load (untuk mode edit)
    if (tipeSelect) {
        toggleDinamicFields(tipeSelect.value);
        tipeSelect.addEventListener('change', function() {
            toggleDinamicFields(this.value);
        });
    }

    function updateJudulCounter() {
        if (judulInput && judulCount) judulCount.textContent = judulInput.value.length;
    }

    if (judulInput) { judulInput.addEventListener('input', updateJudulCounter); updateJudulCounter(); }

    function saveToLocalStorage() {
        localStorage.setItem('draft_surat', JSON.stringify({
            judul_perihal : judulInput ? judulInput.value : '',
            tipe_surat    : tipeSelect ? tipeSelect.value : '',
        }));
    }

    if (judulInput)  judulInput.addEventListener('input', saveToLocalStorage);
    if (tipeSelect)  tipeSelect.addEventListener('change', saveToLocalStorage);

    if (form) {
        form.addEventListener('submit', function(e) {
            const judulVal = judulInput ? judulInput.value : '';

            if (DANGER_PATTERN_SURAT.test(judulVal)) {
                e.preventDefault();
                showError('Input mengandung karakter atau pola yang tidak diizinkan (HTML tag, script, dsb). Silakan koreksi dan coba lagi.');
                return;
            }

            localStorage.removeItem('draft_surat');
        });
    }
})();

document.addEventListener('DOMContentLoaded', function () {
    if (typeof initLetterAttachmentUploader === 'function') {
        initLetterAttachmentUploader('letterAttachments', 'attachmentPreviewList');
    }

    document.querySelectorAll('.btn-hapus-lampiran').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.getAttribute('data-url');
            showConfirm('Yakin ingin menghapus lampiran ini? Lampiran akan dihapus secara permanen.', 'Hapus Lampiran', 'Ya, Hapus')
                .then(confirmed => {
                    if (confirmed) postTo(url);
                });
        });
    });
});
</script>
<?= $this->endSection() ?>
