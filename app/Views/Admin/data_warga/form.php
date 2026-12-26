<?= $this->extend('Admin/layout') ?>

<?= $this->section('content') ?>
<?php
use App\Libraries\WargaData;

$value  = static fn (string $field): string => (string) old($field, $warga[$field] ?? '', false);
$action = base_url($id === null ? '/admin/warga' : '/admin/warga/' . $id);
?>
<div class="mb-4 mt-2 d-flex justify-content-between align-items-end gap-3">
    <h2 class="fw-bold text-dark mb-0">
        <?= $id === null ? 'Tambah' : 'Edit' ?> <span style="color: #15803d;">Data Warga</span>
    </h2>
    <a href="<?= base_url('/admin/warga') ?>" class="btn btn-light border">Kembali</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="post" action="<?= $action ?>" autocomplete="off">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="nik">NIK <span class="text-danger">*</span></label>
                    <input type="text" inputmode="numeric" maxlength="16" pattern="\d{16}" class="form-control digits-only" id="nik" name="nik" value="<?= esc($value('nik')) ?>" title="16 digit angka" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="no_kk">No KK <span class="text-danger">*</span></label>
                    <input type="text" inputmode="numeric" maxlength="16" pattern="\d{16}" class="form-control digits-only" id="no_kk" name="no_kk" value="<?= esc($value('no_kk')) ?>" title="16 digit angka" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" maxlength="120" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= esc($value('nama_lengkap')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="jenis_kelamin">Jenis Kelamin <span class="text-danger">*</span></label>
                    <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">Pilih jenis kelamin</option>
                        <?php foreach (WargaData::JENIS_KELAMIN as $option): ?>
                            <option value="<?= esc($option) ?>" <?= $value('jenis_kelamin') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="tempat_lahir">Tempat Lahir</label>
                    <input type="text" maxlength="80" class="form-control" id="tempat_lahir" name="tempat_lahir" value="<?= esc($value('tempat_lahir')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="tanggal_lahir">Tanggal Lahir</label>
                    <input type="date" max="<?= date('Y-m-d') ?>" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="<?= esc($value('tanggal_lahir')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="agama">Agama</label>
                    <input type="text" maxlength="30" list="agamaList" class="form-control" id="agama" name="agama" value="<?= esc($value('agama')) ?>">
                    <datalist id="agamaList">
                        <?php foreach (WargaData::AGAMA as $option): ?><option value="<?= esc($option) ?>"></option><?php endforeach; ?>
                    </datalist>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pendidikan">Pendidikan</label>
                    <input type="text" maxlength="60" list="pendidikanList" class="form-control" id="pendidikan" name="pendidikan" value="<?= esc($value('pendidikan')) ?>">
                    <datalist id="pendidikanList">
                        <?php foreach (WargaData::PENDIDIKAN as $option): ?><option value="<?= esc($option) ?>"></option><?php endforeach; ?>
                    </datalist>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pekerjaan">Jenis Pekerjaan</label>
                    <input type="text" maxlength="80" class="form-control" id="pekerjaan" name="pekerjaan" value="<?= esc($value('pekerjaan')) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="golongan_darah">Golongan Darah</label>
                    <select class="form-select" id="golongan_darah" name="golongan_darah">
                        <option value="">-</option>
                        <?php foreach (WargaData::GOLONGAN_DARAH as $option): ?>
                            <option value="<?= esc($option) ?>" <?= $value('golongan_darah') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="status_keluarga">Status Dalam Keluarga</label>
                    <select class="form-select" id="status_keluarga" name="status_keluarga">
                        <option value="">-</option>
                        <?php foreach (WargaData::STATUS_KELUARGA as $option): ?>
                            <option value="<?= esc($option) ?>" <?= $value('status_keluarga') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="alamat">Alamat</label>
                    <textarea maxlength="255" rows="2" class="form-control" id="alamat" name="alamat"><?= esc($value('alamat')) ?></textarea>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-success">Simpan</button>
                <a href="<?= base_url('/admin/warga') ?>" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.digits-only').forEach(input => {
    input.addEventListener('input', () => { input.value = input.value.replace(/\D/g, ''); });
});
</script>
<?= $this->endSection() ?>
