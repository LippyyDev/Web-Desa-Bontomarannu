<?= $this->extend('Guest/auth_layout') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/guest/auth/register.css?v=' . time()) ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$heroImages = [
    base_url('assets/img/Bantaeng (1).jpg'),
    base_url('assets/img/Bantaeng (2).jpg'),
    base_url('assets/img/Bantaeng (3).jpg'),
    base_url('assets/img/Bantaeng (4).jpg'),
    base_url('assets/img/Bantaeng (5).jpg')
];
?>

<section class="auth-section position-relative overflow-hidden">
    <!-- Hero Background Start -->
    <div class="hero-media" aria-hidden="true">
        <div id="heroBgCarousel" class="carousel slide carousel-fade h-100 w-100" data-bs-ride="carousel" data-bs-pause="false" data-bs-interval="4000">
            <div class="carousel-inner h-100 w-100">
                <?php foreach ($heroImages as $index => $img): ?>
                    <div class="carousel-item h-100 w-100 <?= $index === 0 ? 'active' : '' ?>" 
                         style="background-image: url('<?= esc($img) ?>'); background-size: cover; background-position: center;">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="hero-overlay" aria-hidden="true"></div>
    <div class="hero-texture position-absolute w-100 h-100" aria-hidden="true" style="inset: 0; z-index: -1; pointer-events: none;"></div>
    <!-- Hero Background End -->

    <div class="container position-relative z-2 d-flex justify-content-center align-items-center w-100 h-100">
        <div class="glass-card p-4 p-md-5">
            <div class="text-center mb-4">
                <a href="<?= base_url('/') ?>">
                    <img src="<?= base_url('assets/img/logo-sm.webp') ?>" alt="Logo Desa" width="60" class="mb-3 drop-shadow">
                </a>
                <h4 class="fw-bold mb-1 text-white">Registrasi</h4>
                <p class="text-white-50 small">
                    <?= $metode === 'nik'
                        ? 'Masukkan NIK dan tanggal lahir yang terdata di kantor desa.'
                        : 'Buat akun warga untuk mengajukan surat dan memantau status.' ?>
                </p>
            </div>

            <?php if (! $nikOnly): ?>
                <div class="d-flex gap-2 mb-4" role="group" aria-label="Cara daftar">
                    <?php foreach (['email' => 'Pakai Email', 'nik' => 'Pakai NIK'] as $key => $label): ?>
                        <a href="<?= base_url('/register?metode=' . $key) ?>"
                           class="btn btn-sm flex-fill <?= $metode === $key ? 'btn-light fw-semibold' : 'btn-outline-light' ?>"
                           <?= $metode === $key ? 'aria-current="true"' : '' ?>><?= $label ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= base_url('/register') ?>" id="registerForm">
                <?= csrf_field() ?>
                <input type="hidden" name="metode" value="<?= $metode ?>">
                <?php if ($metode === 'nik'): ?>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small mb-1" for="regNik">NIK</label>
                        <input type="text" inputmode="numeric" maxlength="16" pattern="\d{16}" title="16 digit angka" class="form-control glass-input" id="regNik" name="nik" value="<?= esc(old('nik', '', false)) ?>" required placeholder="16 digit NIK">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small mb-1" for="regTanggalLahir">Tanggal Lahir</label>
                        <input type="date" class="form-control glass-input" style="color-scheme: dark;" id="regTanggalLahir" name="tanggal_lahir" value="<?= esc(old('tanggal_lahir', '', false)) ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small mb-1">Username</label>
                        <input type="text" class="form-control glass-input" name="username" value="<?= old('username') ?>" required placeholder="Masukkan username">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-white-50 small mb-1">Email</label>
                        <input type="email" class="form-control glass-input" name="email" value="<?= old('email') ?>" required placeholder="Masukkan email">
                    </div>
                <?php endif; ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small mb-1" for="regPassword">Password</label>
                        <div class="password-field">
                            <input type="password" class="form-control glass-input" id="regPassword" name="password" minlength="6" required placeholder="Password">
                            <button type="button" class="password-toggle" data-target="regPassword"
                                    aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-white-50 small mb-1" for="regPasswordConfirm">Konfirmasi Password</label>
                        <div class="password-field">
                            <input type="password" class="form-control glass-input" id="regPasswordConfirm" name="password_confirm" required placeholder="Konfirmasi">
                            <button type="button" class="password-toggle" data-target="regPasswordConfirm"
                                    aria-label="Tampilkan konfirmasi password" aria-pressed="false" title="Tampilkan konfirmasi password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <button class="btn glass-btn w-100 fw-bold" type="submit" id="registerSubmitBtn">Daftar</button>
            </form>

            <div class="text-center small mt-4 text-white-50">
                Sudah punya akun? <a href="<?= base_url('/login') ?>" class="text-white fw-semibold text-decoration-none hover-white">Login di sini</a>
            </div>
            
            <div class="mt-4 pt-3 border-top border-secondary border-opacity-50 text-center">
                <a href="<?= base_url('/') ?>" class="text-white-50 text-decoration-none hover-white small">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// Tampilkan / sembunyikan password
document.querySelectorAll('#registerForm .password-toggle').forEach(function (toggle) {
    const input = document.getElementById(toggle.dataset.target);
    const nama  = toggle.dataset.target === 'regPasswordConfirm' ? 'konfirmasi password' : 'password';

    toggle.addEventListener('click', function () {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        const label = (show ? 'Sembunyikan ' : 'Tampilkan ') + nama;
        toggle.setAttribute('aria-label', label);
        toggle.setAttribute('title', label);
        toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        input.focus();
    });
});
</script>
<script>
(function () {
    const nik = document.getElementById('regNik');
    if (nik) nik.addEventListener('input', () => { nik.value = nik.value.replace(/\D/g, ''); });

    let countdown = <?= (int) ($rateLimit['seconds_left'] ?? 0) ?>;
    if (countdown <= 0) return;

    const btn    = document.getElementById('registerSubmitBtn');
    const inputs = document.querySelectorAll('#registerForm input:not([type="hidden"])');
    inputs.forEach(el => { el.disabled = true; });
    btn.disabled = true;

    (function tick() {
        if (countdown <= 0) {
            btn.disabled = false;
            btn.textContent = 'Daftar';
            inputs.forEach(el => { el.disabled = false; });
            return;
        }
        btn.textContent = 'Coba lagi dalam ' + Math.floor(countdown / 60) + ':' + String(countdown % 60).padStart(2, '0');
        countdown--;
        setTimeout(tick, 1000);
    })();
})();
</script>
<?= $this->endSection() ?>
