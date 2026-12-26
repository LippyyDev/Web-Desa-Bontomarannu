<?php

namespace App\Controllers\Guest;

use App\Controllers\BaseController;
use App\Libraries\DataCipher;
use App\Libraries\EmailService;
use App\Libraries\WargaData;
use App\Models\AppSettingModel;
use App\Models\DataWargaModel;
use App\Models\NotificationModel;
use App\Models\UserModel;
use App\Models\UserProfileModel;

class AuthController extends BaseController
{
    // ─── Konstanta Rate Limit ─────────────────────────────────────────────────

    private const LOGIN_MAX_ATTEMPTS   = 3;    // per akun/NIK yang disasar
    private const LOGIN_BLOCK_SECONDS  = 900;  // 15 menit
    private const IP_MAX_FAILURES      = 15;   // total per IP, agar tidak bisa mencoba banyak akun bergantian
    private const OTP_COOLDOWN_SECONDS = 60;   // 60 detik per request
    private const OTP_MAX_REQUESTS     = 5;    // maks request dalam 1 jam
    private const OTP_FREEZE_SECONDS   = 3600; // pembekuan 1 jam
    private const OTP_WINDOW_SECONDS   = 3600; // jendela waktu 1 jam
    private const OTP_MAX_GUESSES      = 5;    // salah tebak per kode, setelah itu kode dibuang
    private const MAIL_MAX_PER_IP      = 10;   // email pendaftaran/verifikasi per IP per jam
    private const SQ_MAX_PER_ACCOUNT   = 5;    // jawaban salah per akun per 24 jam, dari IP mana pun
    private const ACCOUNT_MAX_FAILURES = 5;    // password salah per akun per jam, dari IP mana pun
    private const ACCOUNT_WINDOW       = 3600;
    private const KNOWN_DEVICE_SECONDS = 7776000; // 90 hari

    // ─── Notifikasi Admin ─────────────────────────────────────────────────────

    /**
     * Kirim notifikasi ke semua akun admin ketika ada registrasi baru.
     */
    private function notifyAdmins(string $username, ?string $email): void
    {
        $userModel  = new UserModel();
        $notifModel = new NotificationModel();

        $admins = $userModel->where('role', 'admin')->findAll();
        $now    = date('Y-m-d H:i:s');

        foreach ($admins as $admin) {
            $notifModel->insert([
                'user_id'    => $admin['id'],
                'type'       => 'new_registration',
                'title'      => 'Akun Baru Terdaftar',
                'message'    => $email === null
                    ? "Pengguna baru \"$username\" telah mendaftar menggunakan NIK."
                    : "Pengguna baru \"$username\" ($email) telah berhasil mendaftar dan memverifikasi akunnya.",
                'is_read'    => 0,
                'created_at' => $now,
            ]);
        }
    }

    // ─── Crypto Helpers ───────────────────────────────────────────────────────

    private function generateOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function generateVerificationToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Buat signed token untuk magic link reset password.
     * Format: base64url(payload).hmac_sha256
     * Tidak memerlukan tabel database — diverifikasi via HMAC.
     * Harus base64url: token dipakai di URL, dan "+", "/", "=" ditolak permittedURIChars.
     * $passwordFingerprint mengikat token ke password saat ini: begitu diganti, tautannya hangus.
     */
    private function generateSignedResetToken(string $email, string $otp, string $passwordFingerprint): string
    {
        $payload = rtrim(strtr(base64_encode(json_encode([
            'email' => $email,
            'otp'   => $otp,
            'exp'   => time() + 3600,
            'pw'    => $passwordFingerprint,
        ])), '+/', '-_'), '=');
        $sig     = hash_hmac('sha256', $payload, (new DataCipher())->deriveKey('reset-link'));
        return $payload . '.' . $sig;
    }

    /**
     * Sidik jari password yang tersimpan, untuk tahu apakah password sudah berganti.
     */
    private function passwordFingerprint(array $user): string
    {
        return hash_hmac('sha256', (string) $user['password_hash'], (new DataCipher())->deriveKey('reset-link'));
    }

    /**
     * Verifikasi signed token dari magic link.
     * Return array payload jika valid, null jika tidak valid / kedaluwarsa.
     */
    private function verifySignedResetToken(string $token): ?array
    {
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$payload, $sig] = $parts;
        $expected = hash_hmac('sha256', $payload, (new DataCipher())->deriveKey('reset-link'));

        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $data = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
        if (!$data || !isset($data['exp']) || $data['exp'] < time()) {
            return null;
        }

        return $data;
    }

    // ─── Rate Limit: Login & Daftar ───────────────────────────────────────────

    /**
     * Buat cache key berbasis IP yang di-hash untuk keamanan.
     */
    private function ipKey(string $prefix): string
    {
        return $prefix . '_' . md5($this->request->getIPAddress());
    }

    /**
     * Cache key penghitung kegagalan untuk satu sasaran (akun/NIK) dari IP saat ini.
     */
    private function failKey(string $scope, string $target): string
    {
        return $scope . '_fail_' . md5($this->request->getIPAddress() . '|' . strtolower($target));
    }

    /**
     * Cek status rate limit untuk IP saat ini. $scope: 'login' atau 'register'.
     * Return: ['blocked' => true,  'seconds_left' => int]
     *      or ['blocked' => false]
     */
    private function getRateLimit(string $scope): array
    {
        $blockedUntil = cache($this->ipKey($scope . '_block'));
        if ($blockedUntil && $blockedUntil > time()) {
            return ['blocked' => true, 'seconds_left' => (int) ($blockedUntil - time())];
        }

        return ['blocked' => false];
    }

    /**
     * Catat satu kegagalan. IP diblokir jika satu sasaran gagal LOGIN_MAX_ATTEMPTS kali,
     * atau total kegagalan dari IP itu mencapai IP_MAX_FAILURES.
     */
    private function recordFailure(string $scope, string $target): array
    {
        $targetKey = $this->failKey($scope, $target);
        // Jendela tetap 15 menit, supaya salah ketik yang sesekali di jaringan bersama tidak menumpuk terus.
        $totalKey  = $this->ipKey($scope . '_total_' . intdiv(time(), self::LOGIN_BLOCK_SECONDS));

        $count = (int) (cache($targetKey) ?? 0) + 1;
        $total = (int) (cache($totalKey) ?? 0) + 1;
        cache()->save($targetKey, $count, self::LOGIN_BLOCK_SECONDS);
        cache()->save($totalKey, $total, self::LOGIN_BLOCK_SECONDS);

        if ($count >= self::LOGIN_MAX_ATTEMPTS || $total >= self::IP_MAX_FAILURES) {
            cache()->save($this->ipKey($scope . '_block'), time() + self::LOGIN_BLOCK_SECONDS, self::LOGIN_BLOCK_SECONDS);
            // Setelah masa blokir habis, hitungan mulai dari nol lagi.
            cache()->delete($targetKey);
            cache()->delete($totalKey);

            return ['blocked' => true, 'seconds_left' => self::LOGIN_BLOCK_SECONDS];
        }

        return [
            'blocked'   => false,
            'remaining' => min(self::LOGIN_MAX_ATTEMPTS - $count, self::IP_MAX_FAILURES - $total),
        ];
    }

    /**
     * Reset hitungan sasaran yang berhasil saja. Total per IP sengaja tidak direset,
     * supaya login/daftar sukses tidak bisa dipakai untuk mengulang tebakan.
     */
    private function clearFailures(string $scope, string $target): void
    {
        cache()->delete($this->failKey($scope, $target));
    }

    // ─── Rate Limit: Login per Akun (berlaku untuk semua IP) ──────────────────

    /**
     * Cache key percobaan password satu akun. Browser yang pernah login ke akun itu punya hitungan
     * sendiri, supaya orang lain tidak bisa mengunci pemiliknya. Sidik jari password ikut masuk,
     * jadi ganti password mengulang hitungan dari nol.
     */
    private function accountAttemptKey(?array $user, string $identity): string
    {
        $who = $user
            ? $user['id'] . '|' . $this->passwordFingerprint($user) . '|' . $this->knownDevice($user)
            : 'tanpa-akun|' . strtolower($identity);

        return 'login_acct_' . md5($who . '|' . intdiv(time(), self::ACCOUNT_WINDOW));
    }

    /**
     * Tambah atau kembalikan satu jatah percobaan. Jatah diambil sebelum password diperiksa dan
     * dikunci dengan flock, supaya permintaan serentak dari banyak IP tidak sama-sama lolos.
     * Return false jika jatahnya sudah habis.
     */
    private function changeAttempts(string $key, int $delta): bool
    {
        $lock = fopen(WRITEPATH . 'cache/login_attempts.lock', 'c');
        flock($lock, LOCK_EX);

        try {
            $count = (int) (cache($key) ?? 0);
            if ($delta > 0 && $count >= self::ACCOUNT_MAX_FAILURES) {
                return false;
            }
            cache()->save($key, max(0, $count + $delta), self::ACCOUNT_WINDOW);

            return true;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    // ─── Browser yang Dikenal ─────────────────────────────────────────────────

    private function deviceSignature(array $user, string $nonce, string $expires): string
    {
        $data = implode('|', [$user['id'], $nonce, $expires, $user['password_hash']]);

        return hash_hmac('sha256', $data, (new DataCipher())->deriveKey('known-device'));
    }

    /**
     * Nomor acak browser ini jika ia pernah login ke akun tersebut, atau '' jika belum.
     */
    private function knownDevice(array $user): string
    {
        $cookie = $this->request->getCookie('dikenal_' . $user['id']);
        $parts  = is_string($cookie) ? explode('.', $cookie) : [];
        if (count($parts) !== 3) {
            return '';
        }

        [$nonce, $expires, $signature] = $parts;
        $valid = (int) $expires >= time() && hash_equals($this->deviceSignature($user, $nonce, $expires), $signature);

        return $valid ? $nonce : '';
    }

    private function rememberDevice(array $user): void
    {
        $nonce   = $this->knownDevice($user) ?: bin2hex(random_bytes(16));
        $expires = (string) (time() + self::KNOWN_DEVICE_SECONDS);

        setcookie('dikenal_' . $user['id'], $nonce . '.' . $expires . '.' . $this->deviceSignature($user, $nonce, $expires), [
            'expires'  => (int) $expires,
            'path'     => config('Cookie')->path,
            'domain'   => config('Cookie')->domain,
            'secure'   => $this->request->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // ─── Rate Limit: OTP ─────────────────────────────────────────────────────

    /**
     * Cek status rate limit OTP untuk IP saat ini.
     * Return salah satu dari:
     *   ['ok'       => true, 'request_count' => int, 'requests' => array]
     *   ['cooldown' => true, 'seconds_left'  => int]
     *   ['frozen'   => true, 'seconds_left'  => int]
     */
    private function getOtpRateLimit(): array
    {
        $freezeKey   = $this->ipKey('otp_freeze');
        $requestsKey = $this->ipKey('otp_requests');

        // Cek pembekuan aktif
        $frozenUntil = cache($freezeKey);
        if ($frozenUntil && $frozenUntil > time()) {
            return ['frozen' => true, 'seconds_left' => (int) ($frozenUntil - time())];
        }

        // Ambil log timestamp request OTP dalam 1 jam terakhir
        $requests = cache($requestsKey) ?? [];
        $now      = time();
        $cutoff   = $now - self::OTP_WINDOW_SECONDS;
        $requests = array_values(array_filter($requests, fn ($t) => $t > $cutoff));

        // Cek cooldown 60 detik sejak request terakhir
        if (!empty($requests)) {
            $sinceLastRequest = $now - max($requests);
            if ($sinceLastRequest < self::OTP_COOLDOWN_SECONDS) {
                return ['cooldown' => true, 'seconds_left' => (int) (self::OTP_COOLDOWN_SECONDS - $sinceLastRequest)];
            }
        }

        return ['ok' => true, 'request_count' => count($requests), 'requests' => $requests];
    }

    /**
     * Catat satu request OTP. Bekukan IP jika >= OTP_MAX_REQUESTS dalam 1 jam.
     */
    private function recordOtpRequest(): void
    {
        $freezeKey   = $this->ipKey('otp_freeze');
        $requestsKey = $this->ipKey('otp_requests');

        $requests = cache($requestsKey) ?? [];
        $now      = time();
        $cutoff   = $now - self::OTP_WINDOW_SECONDS;
        $requests = array_values(array_filter($requests, fn ($t) => $t > $cutoff));
        $requests[] = $now;

        cache()->save($requestsKey, $requests, self::OTP_WINDOW_SECONDS);

        // Bekukan jika sudah >= 5 request dalam 1 jam
        if (count($requests) >= self::OTP_MAX_REQUESTS) {
            cache()->save($freezeKey, $now + self::OTP_FREEZE_SECONDS, self::OTP_FREEZE_SECONDS);
        }
    }

    /**
     * Jatah kirim email OTP. Dihitung per alamat tujuan (supaya inbox orang tidak bisa dibanjiri
     * dari banyak IP) dan, untuk pendaftaran/verifikasi, juga per IP.
     * Kembalikan false jika jatah habis; jika true, pengiriman sudah dicatat.
     */
    private function claimOtpMail(string $email, bool $countIp = true): bool
    {
        $limits = ['otp_mail_to_' . md5(strtolower($email)) => self::OTP_MAX_REQUESTS];
        if ($countIp) {
            $limits[$this->ipKey('otp_mail_from')] = self::MAIL_MAX_PER_IP;
        }

        $now  = time();
        $logs = [];
        foreach ($limits as $key => $max) {
            $logs[$key] = array_values(array_filter(cache($key) ?? [], fn ($t) => $t > $now - self::OTP_WINDOW_SECONDS));
            if (count($logs[$key]) >= $max) {
                return false;
            }
        }
        foreach ($logs as $key => $log) {
            cache()->save($key, [...$log, $now], self::OTP_WINDOW_SECONDS);
        }

        return true;
    }

    /**
     * Kode verifikasi salah: hitung di session. Setelah OTP_MAX_GUESSES kali, kodenya dibuang.
     */
    private function rejectOtp(string $sessionKey, array $data)
    {
        $data['guesses'] = ($data['guesses'] ?? 0) + 1;

        if ($data['guesses'] >= self::OTP_MAX_GUESSES) {
            session()->remove($sessionKey);
            session()->remove('pending_verification');

            return redirect()->to($sessionKey === 'pending_registration' ? '/register' : '/login')
                ->with('error', 'Terlalu banyak kode salah. Silakan ulangi untuk mendapatkan kode baru.');
        }

        session()->set($sessionKey, $data);

        return redirect()->back()
            ->with('error', 'OTP tidak valid. Sisa percobaan: ' . (self::OTP_MAX_GUESSES - $data['guesses']) . ' kali.');
    }

    /**
     * Reset lewat pertanyaan keamanan hanya untuk warga. Jawaban bisa diketahui orang dekat,
     * jadi akun admin dan staf wajib memverifikasi lewat email.
     */
    private function canUseSecurityQuestion(?array $user): bool
    {
        return $user !== null
            && $user['role'] === 'user'
            && !empty($user['security_question'])
            && !empty($user['security_answer_hash']);
    }

    /**
     * Catat login di sesi dengan ID sesi baru, supaya ID yang sudah diketahui orang lain
     * sebelum login tidak ikut menjadi sesi yang sudah masuk.
     */
    private function signIn(array $user): void
    {
        session()->regenerate(true);
        session()->set('user', [
            'id'       => $user['id'],
            'username' => $user['username'],
            'email'    => $user['email'],
            'role'     => $user['role'],
        ]);
        $account = (new UserModel())->find($user['id']);
        session()->set('auth_sig', self::passwordSignature((string) $account['password_hash']));
        $this->rememberDevice($account);
    }

    // ─── Login ────────────────────────────────────────────────────────────────

    public function login()
    {
        if ($this->currentUser) {
            return redirect()->to('/dashboard');
        }

        $rateLimit = $this->getRateLimit('login');

        return view('Guest/auth/login', [
            'title'     => 'Login | Website Desa Bonto Marannu',
            'rateLimit' => $rateLimit,
        ]);
    }

    public function doLogin()
    {
        // Cek rate limit login sebelum memproses
        $rateLimit = $this->getRateLimit('login');
        if ($rateLimit['blocked']) {
            return redirect()->back()->with('error', 'Terlalu banyak percobaan login. Akses diblokir selama 15 menit.');
        }

        $identity = trim($this->request->getPost('identity'));
        $password = $this->request->getPost('password');

        $userModel = new UserModel();
        $user      = null;

        if (preg_match('/^\d{16}$/', $identity)) {
            $userId = (new UserProfileModel())->findUserIdByNik($identity);
            $user   = $userId === null ? null : $userModel->find($userId);
        }

        $user ??= $userModel->where('email', $identity)
            ->orWhere('username', $identity)
            ->first();

        // Email, username, dan NIK milik akun yang sama dihitung sebagai satu sasaran.
        $target = $user ? 'user:' . $user['id'] : $identity;

        // Diperiksa sebelum password, supaya saat terkunci tidak ketahuan apakah tebakannya benar.
        $accountKey = $this->accountAttemptKey($user, $identity);
        if (!$this->changeAttempts($accountKey, 1)) {
            return redirect()->back()->withInput()
                ->with('error', 'Terlalu banyak percobaan gagal untuk akun ini. Coba lagi dalam 1 jam, atau pakai "Lupa password".');
        }

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $result = $this->recordFailure('login', $target);
            if ($result['blocked']) {
                return redirect()->back()->withInput()
                    ->with('error', 'Terlalu banyak percobaan login. Akses login diblokir selama 15 menit.');
            }
            return redirect()->back()->withInput()
                ->with('error', 'Kredensial tidak valid. Sisa percobaan: ' . $result['remaining'] . ' kali.');
        }

        $this->changeAttempts($accountKey, -1); // password benar, jatahnya dikembalikan

        if ($user['status'] !== 'aktif') {
            return redirect()->back()->with('error', 'Akun nonaktif. Hubungi admin.');
        }

        if (!(bool) $user['is_verified']) {
            if (!$this->claimOtpMail((string) $user['email'])) {
                return redirect()->back()
                    ->with('error', 'Kode verifikasi sudah terlalu sering dikirim. Cek email Anda, atau coba lagi dalam 1 jam.');
            }

            $otp               = $this->generateOtp();
            $verificationToken = $this->generateVerificationToken();

            $verificationData = [
                'user_id'    => $user['id'],
                'email'      => $user['email'],
                'username'   => $user['username'],
                'otp'        => $otp,
                'token'      => $verificationToken,
                'expires_at' => date('Y-m-d H:i:s', strtotime('+1 hour')),
            ];
            session()->set('pending_user_verification', $verificationData);

            $verificationLink = base_url('/verify/' . $verificationToken);

            try {
                $emailService = new EmailService();
                $emailService->sendOtpRegister($user['email'], $user['username'], $otp, $verificationLink);
            } catch (\Exception $e) {
                log_message('error', 'Gagal queue OTP login: ' . $e->getMessage());
            }

            session()->set('pending_verification', $user['email']);

            return redirect()->to('/verify')
                ->with('info', 'Silakan verifikasi akun terlebih dahulu. Kode OTP dan link verifikasi telah dikirim ke email Anda.');
        }

        // Login berhasil — reset counter kegagalan
        $this->clearFailures('login', $target);

        $this->signIn($user);

        return redirect()->to('/dashboard');
    }

    // ─── Register ─────────────────────────────────────────────────────────────

    public function register()
    {
        $nikOnly = (new AppSettingModel())->isNikOnlyRegistration();
        $metode  = old('metode') ?? $this->request->getGet('metode');

        return view('Guest/auth/register', [
            'title'     => 'Daftar Akun | Website Desa Bonto Marannu',
            'nikOnly'   => $nikOnly,
            'metode'    => ($nikOnly || $metode === 'nik') ? 'nik' : 'email',
            'rateLimit' => $this->getRateLimit('register'),
        ]);
    }

    public function doRegister()
    {
        if ($this->getRateLimit('register')['blocked']) {
            return redirect()->back()
                ->with('error', 'Terlalu banyak percobaan daftar yang gagal. Coba lagi setelah 15 menit.');
        }

        if ($this->request->getPost('metode') === 'nik') {
            return $this->registerWithNik();
        }

        if ((new AppSettingModel())->isNikOnlyRegistration()) {
            return redirect()->to('/register')->with('error', 'Saat ini pendaftaran hanya bisa memakai NIK.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');
        $confirm  = (string) $this->request->getPost('password_confirm');

        if ($password !== $confirm) {
            return $this->registerFailed('Password tidak sama.', $email);
        }
        if (strlen($password) < 6) {
            return $this->registerFailed('Password minimal 6 karakter.', $email);
        }

        $userModel = new UserModel();
        $exists    = $userModel->where('email', $email)->orWhere('username', $username)->first();

        if ($exists) {
            return $this->registerFailed('Username atau email sudah digunakan.', $email);
        }

        if (!$this->claimOtpMail($email)) {
            return redirect()->back()->withInput()
                ->with('error', 'Terlalu banyak permintaan kode verifikasi. Coba lagi dalam 1 jam.');
        }

        $this->clearFailures('register', $email);

        $otp               = $this->generateOtp();
        $verificationToken = $this->generateVerificationToken();

        $registrationData = [
            'username'      => $username,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'otp'           => $otp,
            'token'         => $verificationToken,
            'expires_at'    => date('Y-m-d H:i:s', strtotime('+1 hour')),
        ];

        session()->set('pending_registration', $registrationData);

        $verificationLink = base_url('/verify/' . $verificationToken);

        $emailSent = false;
        try {
            $emailService = new EmailService();
            $emailSent    = $emailService->sendOtpRegister($email, $username, $otp, $verificationLink);
        } catch (\Exception $e) {
            log_message('error', 'Gagal queue OTP registrasi: ' . $e->getMessage());
        }

        session()->set('pending_verification', $email);

        if ($emailSent) {
            return redirect()->to('/verify')
                ->with('info', 'Registrasi berhasil! Silakan cek email Anda untuk kode OTP dan link verifikasi.');
        } else {
            return redirect()->to('/verify')
                ->with('warning', 'Registrasi berhasil, namun gagal mengirim email. Silakan coba lagi atau hubungi admin.');
        }
    }

    private function registerFailed(string $message, string $target)
    {
        $result = $this->recordFailure('register', $target);
        $info   = $result['blocked']
            ? ' Pendaftaran diblokir selama 15 menit.'
            : ' Sisa percobaan: ' . $result['remaining'] . ' kali.';

        return redirect()->back()->withInput()->with('error', $message . $info);
    }

    /**
     * Daftar dengan NIK: NIK harus ada di data warga dan belum punya akun.
     * Akun langsung aktif (tanpa email/OTP), profil diisi dari data warga.
     */
    private function registerWithNik()
    {
        $nik      = trim((string) $this->request->getPost('nik'));
        $password = (string) $this->request->getPost('password');
        $confirm  = (string) $this->request->getPost('password_confirm');
        $lahir    = WargaData::parseDate(trim((string) $this->request->getPost('tanggal_lahir')));
        $target   = 'nik:' . $nik;

        if ($password !== $confirm) {
            return $this->registerFailed('Password tidak sama.', $target);
        }
        if (strlen($password) < 6) {
            return $this->registerFailed('Password minimal 6 karakter.', $target);
        }

        $warga        = preg_match('/^\d{16}$/', $nik) ? (new DataWargaModel())->findByNik($nik) : null;
        $profileModel = new UserProfileModel();

        // Pesannya sengaja sama untuk semua sebab, supaya NIK dan tanggal lahir tidak bisa ditebak-tebak.
        // $lahir === null dicek sendiri: warga tanpa tanggal lahir di data desa tidak boleh lolos.
        if (
            $warga === null
            || $lahir === null
            || $warga['tanggal_lahir'] !== $lahir
            || $profileModel->findUserIdByNik($nik) !== null
        ) {
            return $this->registerFailed(
                'NIK dan tanggal lahir tidak dapat dipakai untuk mendaftar. Periksa kembali atau hubungi kantor desa.',
                $target
            );
        }

        $userModel = new UserModel();
        $username  = $this->makeUsername($warga['nama_lengkap']);
        $db        = \Config\Database::connect();

        try {
            $db->transException(true)->transStart();

            $userId = $userModel->insert([
                'username'      => $username,
                'email'         => null,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role'          => 'user',
                'status'        => 'aktif',
                'is_verified'   => 1,
                'daftar_via'    => 'nik',
            ], true);

            $profileModel->insert([
                'user_id'       => $userId,
                'nik'           => $nik,
                'nama_lengkap'  => $warga['nama_lengkap'],
                'jenis_kelamin' => $warga['jenis_kelamin'],
                'tempat_lahir'  => $warga['tempat_lahir'] ?: null,
                'tanggal_lahir' => $lahir,
                'agama'         => $warga['agama'] ?: null,
                'pekerjaan'     => $warga['pekerjaan'] ?: null,
                'alamat'        => $warga['alamat'] ?: null,
            ]);

            $db->transComplete();
        } catch (\Throwable $e) {
            log_message('error', 'Gagal membuat akun dari NIK: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Akun gagal dibuat. Silakan coba lagi.');
        }

        $this->clearFailures('register', $target);
        $this->notifyAdmins($username, null);

        $this->signIn(['id' => $userId, 'username' => $username, 'email' => null, 'role' => 'user']);

        return redirect()->to('/user/dashboard')
            ->with('info', "Akun berhasil dibuat. Username Anda: {$username}. Anda juga bisa login dengan NIK.");
    }

    private function makeUsername(string $name): string
    {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '', strtolower($name)) ?? '');
        $slug = substr($slug !== '' ? $slug : 'warga', 0, 40);

        $userModel = new UserModel();
        do {
            $candidate = $slug . random_int(100, 9999);
        } while ($userModel->where('username', $candidate)->countAllResults() > 0);

        return $candidate;
    }

    // ─── Verify (Registrasi) ──────────────────────────────────────────────────

    public function verify()
    {
        $pendingEmail = session()->get('pending_verification');

        return view('Guest/auth/verify', [
            'title'        => 'Verifikasi Akun | Website Desa Bonto Marannu',
            'pendingEmail' => $pendingEmail,
        ]);
    }

    public function doVerify()
    {
        $email = trim($this->request->getPost('email'));
        $otp   = trim($this->request->getPost('otp'));

        $registrationData     = session()->get('pending_registration');
        $userVerificationData = session()->get('pending_user_verification');

        // Kasus 1: Registrasi baru
        if ($registrationData) {
            if ($registrationData['email'] !== $email) {
                return redirect()->back()->with('error', 'Email tidak sesuai dengan data registrasi.');
            }

            if ($registrationData['otp'] !== $otp) {
                return $this->rejectOtp('pending_registration', $registrationData);
            }

            if (strtotime($registrationData['expires_at']) < time()) {
                session()->remove('pending_registration');
                return redirect()->to('/register')->with('error', 'Kode verifikasi sudah kadaluarsa. Silakan daftar ulang.');
            }

            if ((new AppSettingModel())->isNikOnlyRegistration()) {
                session()->remove('pending_registration');
                session()->remove('pending_verification');

                return redirect()->to('/register')->with('error', 'Pendaftaran dengan email sedang ditutup. Silakan daftar memakai NIK.');
            }

            $userModel = new UserModel();
            $userId    = $userModel->insert([
                'username'      => $registrationData['username'],
                'email'         => $registrationData['email'],
                'password_hash' => $registrationData['password_hash'],
                'role'          => 'user',
                'status'        => 'aktif',
                'is_verified'   => 1,
            ], true);

            $profileModel = new UserProfileModel();
            $profileModel->insert([
                'user_id'      => $userId,
                'nama_lengkap' => $registrationData['username'],
            ]);

            session()->remove('pending_registration');
            session()->remove('pending_verification');

            $this->notifyAdmins($registrationData['username'], $registrationData['email']);

            $user = $userModel->find($userId);
            $this->signIn($user);

            return redirect()->to('/dashboard')->with('success', 'Akun berhasil diverifikasi dan dibuat.');
        }

        // Kasus 2: Verifikasi user yang sudah ada (belum verified)
        if ($userVerificationData) {
            if ($userVerificationData['email'] !== $email) {
                return redirect()->back()->with('error', 'Email tidak sesuai.');
            }

            if ($userVerificationData['otp'] !== $otp) {
                return $this->rejectOtp('pending_user_verification', $userVerificationData);
            }

            if (strtotime($userVerificationData['expires_at']) < time()) {
                session()->remove('pending_user_verification');
                return redirect()->to('/login')->with('error', 'Kode verifikasi sudah kadaluarsa. Silakan login lagi untuk mendapatkan kode baru.');
            }

            $userModel = new UserModel();
            $userModel->update($userVerificationData['user_id'], ['is_verified' => 1]);

            session()->remove('pending_user_verification');
            session()->remove('pending_verification');

            $user = $userModel->find($userVerificationData['user_id']);
            $this->signIn($user);

            return redirect()->to('/dashboard')->with('success', 'Akun berhasil diverifikasi.');
        }

        return redirect()->back()->with('error', 'Sesi verifikasi tidak ditemukan. Silakan daftar atau login ulang.');
    }

    /**
     * Verifikasi via link magic token.
     */
    public function verifyByLink(string $token)
    {
        $registrationData = session()->get('pending_registration');

        if (!$registrationData) {
            return redirect()->to('/register')->with('error', 'Sesi registrasi tidak ditemukan. Silakan daftar ulang.');
        }

        if ($registrationData['token'] !== $token) {
            return redirect()->to('/register')->with('error', 'Link verifikasi tidak valid atau sudah kadaluarsa.');
        }

        if (strtotime($registrationData['expires_at']) < time()) {
            session()->remove('pending_registration');
            return redirect()->to('/register')->with('error', 'Link verifikasi sudah kadaluarsa. Silakan daftar ulang.');
        }

        if ((new AppSettingModel())->isNikOnlyRegistration()) {
            session()->remove('pending_registration');
            session()->remove('pending_verification');

            return redirect()->to('/register')->with('error', 'Pendaftaran dengan email sedang ditutup. Silakan daftar memakai NIK.');
        }

        $userModel = new UserModel();
        $userId    = $userModel->insert([
            'username'      => $registrationData['username'],
            'email'         => $registrationData['email'],
            'password_hash' => $registrationData['password_hash'],
            'role'          => 'user',
            'status'        => 'aktif',
            'is_verified'   => 1,
        ], true);

        $profileModel = new UserProfileModel();
        $profileModel->insert([
            'user_id'      => $userId,
            'nama_lengkap' => $registrationData['username'],
        ]);

        session()->remove('pending_registration');
        session()->remove('pending_verification');

        $this->notifyAdmins($registrationData['username'], $registrationData['email']);

        $user = $userModel->find($userId);
        $this->signIn($user);

        return redirect()->to('/dashboard')->with('success', 'Akun berhasil diverifikasi dan dibuat.');
    }

    // ─── Forgot Password ──────────────────────────────────────────────────────

    public function forgotPassword()
    {
        $otpRateLimit = $this->getOtpRateLimit();

        return view('Guest/auth/forgot', [
            'title'        => 'Lupa Password | Website Desa Bonto Marannu',
            'otpRateLimit' => $otpRateLimit,
        ]);
    }

    public function sendReset()
    {
        // Cek OTP rate limit terlebih dahulu
        $otpRateLimit = $this->getOtpRateLimit();

        if (isset($otpRateLimit['frozen']) && $otpRateLimit['frozen']) {
            return redirect()->back()
                ->with('error', 'Terlalu banyak permintaan OTP. IP Anda dibekukan, coba lagi nanti.');
        }

        if (isset($otpRateLimit['cooldown']) && $otpRateLimit['cooldown']) {
            return redirect()->back()
                ->with('error', 'Mohon tunggu ' . $otpRateLimit['seconds_left'] . ' detik sebelum meminta OTP lagi.');
        }

        $email = trim((string) $this->request->getPost('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Format email tidak valid.');
        }

        // Email terdaftar maupun tidak dijawab sama persis, supaya halaman ini tidak bisa
        // dipakai memeriksa siapa yang punya akun. Tanpa akun, user_id 0 dan tidak ada email.
        $userModel = new UserModel();
        $user      = $userModel->where('email', $email)->first();

        if (!$this->claimOtpMail($email, false)) {
            return redirect()->back()->with('error', 'Terlalu banyak permintaan kode untuk email ini. Coba lagi dalam 1 jam.');
        }

        $otp        = $this->generateOtp();
        $passwordFp = $user ? $this->passwordFingerprint($user) : '';

        $resetData = [
            'user_id'               => $user['id'] ?? 0,
            'email'                 => $user['email'] ?? $email,
            'username'              => $user['username'] ?? '',
            'otp'                   => $otp,
            'expires_at'            => date('Y-m-d H:i:s', strtotime('+1 hour')),
            'has_security_question' => $this->canUseSecurityQuestion($user),
            'pw'                    => $passwordFp,
        ];
        // Permintaan reset baru harus diverifikasi dari nol.
        session()->remove('reset_otp_verified');
        session()->set('pending_password_reset', $resetData);
        session()->set('pending_reset', $email);

        $emailSent = $user === null;
        if ($user) {
            try {
                $token        = $this->generateSignedResetToken($email, $otp, $passwordFp);
                $emailService = new EmailService();
                $emailSent    = $emailService->sendOtpReset($email, $user['username'], $otp, base_url('/reset-password/' . urlencode($token)));
            } catch (\Exception $e) {
                log_message('error', 'Gagal queue OTP reset password: ' . $e->getMessage());
            }
        }

        // Catat request OTP (setelah proses, terlepas dari sukses email)
        $this->recordOtpRequest();

        if ($emailSent) {
            return redirect()->to('/verify-reset')
                ->with('info', 'Jika email tersebut terdaftar, kode OTP sudah dikirim. Silakan cek inbox email Anda.');
        } else {
            return redirect()->to('/verify-reset')
                ->with('warning', 'Gagal mengirim email. Silakan coba lagi nanti atau hubungi admin.');
        }
    }

    // ─── Verify Reset (OTP lupa password) ────────────────────────────────────

    public function verifyReset()
    {
        $otpRateLimit = $this->getOtpRateLimit();
        $resetData    = session()->get('pending_password_reset');

        // Cek apakah sebelumnya dari halaman SQ yang error (auto-buka kembali form SQ)
        $sqOpen          = (bool) session()->getFlashdata('sq_open');
        $sqLockedSeconds = (int)  (session()->getFlashdata('sq_locked_seconds') ?? 0);

        return view('Guest/auth/verify_reset', [
            'title'               => 'Verifikasi OTP | Website Desa Bonto Marannu',
            'pendingEmail'        => session()->get('pending_reset'),
            'otpRateLimit'        => $otpRateLimit,
            'hasSecurityQuestion' => !empty($resetData['has_security_question']),
            'sqOpen'              => $sqOpen,
            'sqLockedSeconds'     => $sqLockedSeconds,
            'securityQuestion'    => '', // Pertanyaan tidak ditampilkan di sini — hanya di form JS toggle
        ]);
    }

    /**
     * Kirim ulang OTP reset password via AJAX.
     * Endpoint: POST /resend-otp
     */
    public function resendOtp()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => 'Bad request.',
            ]);
        }

        // Cek OTP rate limit
        $otpRateLimit = $this->getOtpRateLimit();

        if (isset($otpRateLimit['frozen']) && $otpRateLimit['frozen']) {
            return $this->response->setJSON([
                'success'      => false,
                'frozen'       => true,
                'seconds_left' => $otpRateLimit['seconds_left'],
                'message'      => 'IP Anda dibekukan karena terlalu banyak permintaan OTP. Coba lagi nanti.',
            ]);
        }

        if (isset($otpRateLimit['cooldown']) && $otpRateLimit['cooldown']) {
            return $this->response->setJSON([
                'success'      => false,
                'cooldown'     => true,
                'seconds_left' => $otpRateLimit['seconds_left'],
                'message'      => 'Mohon tunggu ' . $otpRateLimit['seconds_left'] . ' detik sebelum meminta OTP lagi.',
            ]);
        }

        // Cek sesi reset yang aktif
        $resetData = session()->get('pending_password_reset');
        if (!$resetData) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sesi tidak ditemukan. Silakan mulai ulang proses lupa password.',
            ]);
        }

        if (!$this->claimOtpMail($resetData['email'], false)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Terlalu banyak permintaan kode untuk email ini. Coba lagi dalam 1 jam.',
            ]);
        }

        // Generate OTP & token baru
        $otp   = $this->generateOtp();
        $token = $this->generateSignedResetToken($resetData['email'], $otp, (string) ($resetData['pw'] ?? ''));

        // Update sesi dengan OTP baru
        $resetData['otp']        = $otp;
        $resetData['guesses']    = 0;
        $resetData['expires_at'] = date('Y-m-d H:i:s', strtotime('+1 hour'));
        session()->set('pending_password_reset', $resetData);

        $directUrl = base_url('/reset-password/' . urlencode($token));

        try {
            if (!empty($resetData['user_id'])) {
                $emailService = new EmailService();
                $emailService->sendOtpReset($resetData['email'], $resetData['username'], $otp, $directUrl);
            }
        } catch (\Exception $e) {
            log_message('error', 'Gagal resend OTP reset: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal mengirim email. Silakan coba lagi.',
            ]);
        }

        // Catat request OTP
        $this->recordOtpRequest();

        // Cek apakah setelah record sekarang IP langsung dibekukan
        $newLimit  = $this->getOtpRateLimit();
        $nowFrozen = isset($newLimit['frozen']) && $newLimit['frozen'];

        return $this->response->setJSON([
            'success'      => true,
            'cooldown'     => true,
            'seconds_left' => self::OTP_COOLDOWN_SECONDS,
            'frozen_after' => $nowFrozen,
            'message'      => 'Kode OTP baru telah dikirim ke email Anda.',
        ]);
    }

    /**
     * Magic link reset password.
     * Dipanggil ketika user klik tombol/link di email.
     * Token sudah berisi OTP yang terenkripsi dengan HMAC — tanpa perlu tabel DB.
     */
    public function resetByLink(string $token)
    {
        $data = $this->verifySignedResetToken(urldecode($token));

        if (!$data) {
            return redirect()->to('/forgot-password')
                ->with('error', 'Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan minta ulang.');
        }

        $userModel = new UserModel();
        $user      = $userModel->where('email', $data['email'])->first();

        if (!$user) {
            return redirect()->to('/forgot-password')
                ->with('error', 'Akun tidak ditemukan.');
        }

        if (!hash_equals($this->passwordFingerprint($user), (string) ($data['pw'] ?? ''))) {
            return redirect()->to('/forgot-password')
                ->with('error', 'Tautan reset password sudah tidak berlaku. Silakan minta ulang.');
        }

        session()->set('pending_password_reset', [
            'pw'         => $data['pw'],
            'user_id'    => $user['id'],
            'email'      => $user['email'],
            'username'   => $user['username'],
            'otp'        => $data['otp'],
            'expires_at' => date('Y-m-d H:i:s', $data['exp']),
        ]);
        session()->set('reset_otp_verified', (int) $user['id']);

        return redirect()->to('/new-password')
            ->with('success', 'Tautan berhasil diverifikasi. Silakan buat password baru Anda.');
    }

    public function doVerifyReset()
    {
        $email = trim($this->request->getPost('email'));
        $otp   = trim($this->request->getPost('otp'));

        $resetData = session()->get('pending_password_reset');

        if (!$resetData) {
            return redirect()->back()->with('error', 'Sesi reset password tidak ditemukan. Silakan request ulang.');
        }

        if (strcasecmp((string) $resetData['email'], $email) !== 0) {
            return redirect()->back()->with('error', 'Email tidak sesuai.');
        }

        // Cek rate limit percobaan OTP salah (maks 3x per 1 jam per IP)
        $otpFailKey = 'otp_fail_' . md5($this->request->getIPAddress());
        $otpFails   = (int) (cache($otpFailKey) ?? 0);
        if ($otpFails >= 3) {
            return redirect()->back()->with('error', 'Terlalu banyak percobaan OTP salah. Silakan request OTP baru dalam 1 jam.');
        }

        if ($resetData['otp'] !== $otp || empty($resetData['user_id'])) {
            $otpFails++;
            cache()->save($otpFailKey, $otpFails, 3600); // lock 1 jam

            // Batas per kode juga, supaya berganti-ganti IP tidak menambah jatah tebakan.
            $resetData['guesses'] = ($resetData['guesses'] ?? 0) + 1;
            if ($resetData['guesses'] >= self::OTP_MAX_GUESSES) {
                session()->remove('pending_password_reset');

                return redirect()->to('/forgot-password')
                    ->with('error', 'Terlalu banyak kode salah. Silakan minta kode baru.');
            }
            session()->set('pending_password_reset', $resetData);

            $remaining = 3 - $otpFails;
            if ($remaining <= 0) {
                return redirect()->back()->with('error', 'Terlalu banyak percobaan OTP salah. Silakan request OTP baru dalam 1 jam.');
            }
            return redirect()->back()->with('error', 'OTP tidak valid. Sisa percobaan: ' . $remaining . ' kali.');
        }

        if (strtotime($resetData['expires_at']) < time()) {
            session()->remove('pending_password_reset');
            return redirect()->to('/forgot-password')->with('error', 'Kode OTP kadaluarsa. Silakan request ulang.');
        }

        // OTP benar — reset counter
        cache()->delete($otpFailKey);
        session()->set('reset_otp_verified', (int) $resetData['user_id']);

        return redirect()->to('/new-password')->with('success', 'Kode OTP valid. Silakan buat password baru Anda.');
    }

    // ─── Verify Security Question ─────────────────────────────────────────────

    /**
     * Verifikasi identitas via pertanyaan keamanan saat reset password.
     * Endpoint: POST /verify-security-question
     */
    public function verifySecurityQuestion()
    {
        $resetData = session()->get('pending_password_reset');

        if (!$resetData) {
            return redirect()->to('/forgot-password')
                ->with('error', 'Sesi tidak ditemukan. Silakan mulai ulang proses lupa password.');
        }

        if (empty($resetData['has_security_question'])) {
            return redirect()->to('/verify-reset')
                ->with('error', 'Akun ini tidak memiliki pertanyaan keamanan.');
        }

        // Cek rate limit percobaan jawaban salah (maks 3x per 1 jam per IP)
        $sqFailKey = 'sq_fail_'     . md5($this->request->getIPAddress());
        $sqExpKey  = 'sq_fail_exp_' . md5($this->request->getIPAddress());
        $sqFails   = (int) (cache($sqFailKey) ?? 0);

        if ($sqFails >= 3) {
            // Sudah terkunci — hitung sisa waktu lalu buka form SQ dengan countdown
            $expiry  = (int) (cache($sqExpKey) ?? 0);
            $secsLeft = max(0, $expiry - time());
            session()->setFlashdata('sq_open', true);
            session()->setFlashdata('sq_locked_seconds', $secsLeft);
            return redirect()->to('/verify-reset')
                ->with('error', 'Terlalu banyak percobaan salah. Tunggu ' . ceil($secsLeft / 60) . ' menit atau gunakan OTP email.');
        }

        // Batas per akun juga: jawaban seperti nama atau tempat mudah ditebak bila boleh dicoba terus.
        $sqUserKey   = 'sq_fail_user_' . (int) $resetData['user_id'];
        $sqUserFails = (int) (cache($sqUserKey) ?? 0);
        if ($sqUserFails >= self::SQ_MAX_PER_ACCOUNT) {
            return redirect()->to('/verify-reset')
                ->with('error', 'Pertanyaan keamanan untuk akun ini dikunci sementara. Gunakan kode OTP email.');
        }

        $answer    = trim($this->request->getPost('security_answer') ?? '');
        $userModel = new UserModel();
        $user      = $userModel->find($resetData['user_id']);

        if (!$this->canUseSecurityQuestion($user)) {
            return redirect()->to('/verify-reset')
                ->with('error', 'Pertanyaan keamanan tidak ditemukan.');
        }

        // Cocokkan jawaban (case-insensitive: di-lowercase sebelum hash)
        if (!password_verify(strtolower($answer), $user['security_answer_hash'])) {
            $sqFails++;
            cache()->save($sqUserKey, $sqUserFails + 1, 86400);
            $expiry = time() + 3600;
            cache()->save($sqFailKey, $sqFails, 3600);  // lock 1 jam
            cache()->save($sqExpKey,  $expiry,  3600);  // simpan waktu kunci

            $remaining = 3 - $sqFails;

            // Selalu buka kembali form SQ setelah error
            session()->setFlashdata('sq_open', true);

            if ($remaining <= 0) {
                $secsLeft = 3600;
                session()->setFlashdata('sq_locked_seconds', $secsLeft);
                return redirect()->to('/verify-reset')
                    ->with('error', 'Terlalu banyak percobaan salah. Tunggu 60 menit atau gunakan OTP email.');
            }

            return redirect()->to('/verify-reset')
                ->with('error', 'Jawaban salah. Sisa percobaan: ' . $remaining . ' kali.');
        }

        // Jawaban benar — reset counter & set session verified
        cache()->delete($sqFailKey);
        cache()->delete($sqUserKey);
        session()->set('reset_otp_verified', (int) $resetData['user_id']);

        return redirect()->to('/new-password')
            ->with('success', 'Identitas berhasil diverifikasi. Silakan buat password baru Anda.');
    }

    /**
     * Ambil teks pertanyaan keamanan dari sesi reset yang aktif.
     * Endpoint: POST /get-security-question (AJAX)
     */
    public function getSecurityQuestion()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false]);
        }

        $resetData = session()->get('pending_password_reset');

        if (!$resetData || empty($resetData['has_security_question'])) {
            return $this->response->setJSON(['success' => false, 'question' => null]);
        }

        $userModel = new UserModel();
        $user      = $userModel->find($resetData['user_id']);

        if (!$this->canUseSecurityQuestion($user)) {
            return $this->response->setJSON(['success' => false, 'question' => null]);
        }

        return $this->response->setJSON([
            'success'  => true,
            'question' => $user['security_question'],
        ]);
    }

    // ─── New Password ─────────────────────────────────────────────────────────

    /**
     * Verifikasi hanya berlaku untuk akun yang diverifikasi, bukan sekadar penanda true/false.
     */
    private function isResetVerified(): bool
    {
        $resetData = session()->get('pending_password_reset');

        if (!$resetData || session()->get('reset_otp_verified') !== (int) $resetData['user_id']) {
            return false;
        }

        // Kalau password sudah berganti sejak reset diminta, permintaan itu hangus.
        $user = (new UserModel())->find($resetData['user_id']);

        return $user !== null && hash_equals($this->passwordFingerprint($user), (string) ($resetData['pw'] ?? ''));
    }

    public function newPassword()
    {
        if (!$this->isResetVerified()) {
            return redirect()->to('/forgot-password')->with('error', 'Akses ditolak. Silakan verifikasi OTP terlebih dahulu.');
        }

        return view('Guest/auth/new_password', [
            'title' => 'Buat Password Baru | Website Desa Bonto Marannu',
        ]);
    }

    public function doNewPassword()
    {
        if (!$this->isResetVerified()) {
            return redirect()->to('/forgot-password')->with('error', 'Sesi tidak valid.');
        }

        $password = $this->request->getPost('password');
        $confirm  = $this->request->getPost('password_confirm');

        if ($password !== $confirm) {
            return redirect()->back()->with('error', 'Password tidak sama.');
        }
        if (!is_string($password) || strlen($password) < 6) {
            return redirect()->back()->with('error', 'Password minimal 6 karakter.');
        }

        $resetData = session()->get('pending_password_reset');

        $userModel = new UserModel();
        $userModel->update($resetData['user_id'], [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        // Yang baru saja membuktikan kepemilikan akun jangan sampai ikut terkunci.
        $this->rememberDevice($userModel->find($resetData['user_id']));

        session()->remove('pending_password_reset');
        session()->remove('pending_reset');
        session()->remove('reset_otp_verified');

        return redirect()->to('/login')->with('success', 'Password berhasil direset. Silakan login dengan password baru.');
    }

    // ─── Logout ───────────────────────────────────────────────────────────────

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login')->with('success', 'Berhasil logout.');
    }
}
