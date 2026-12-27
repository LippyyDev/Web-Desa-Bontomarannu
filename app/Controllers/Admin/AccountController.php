<?php

namespace App\Controllers\Admin;

use App\Controllers\ProtectedController;
use App\Libraries\AccountCleanup;
use App\Models\UserModel;
use App\Models\UserProfileModel;

class AccountController extends ProtectedController
{
    public function index()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        return view('Admin/users/index', [
            'title'         => 'Kelola Pengguna | Website Desa Bonto Marannu',
            'currentUserId' => $this->currentUser['id'] ?? 0,
        ]);
    }

    public function api()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $this->response->setJSON(['success' => false, 'error' => 'Unauthorized'])->setStatusCode(401);
        }

        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['success' => false, 'error' => 'Bad Request'])->setStatusCode(400);
        }

        $db = \Config\Database::connect();

        $page        = $this->pageParam();
        $length      = $this->limitParam('length', 10);
        $search      = trim($this->request->getPost('search') ?? '');
        $roleFilter  = trim($this->request->getPost('role_filter') ?? '');
        $statusFilter= trim($this->request->getPost('status_filter') ?? '');
        $offset      = ($page - 1) * $length;

        // Build base query with join
        $builder = $db->table('users u')
            ->select('u.id, u.username, u.email, u.role, u.status, u.created_at, u.last_seen_at, up.foto_profil, TIMESTAMPDIFF(SECOND, u.last_seen_at, NOW()) as seconds_since_last_seen')
            ->join('user_profiles up', 'up.user_id = u.id', 'left');

        // Apply search filter
        if (!empty($search)) {
            $builder->groupStart()
                ->like('u.username', $search)
                ->orLike('u.email', $search)
                ->orLike('u.role', $search)
                ->orLike('u.status', $search)
                ->groupEnd();
        }

        // Apply role filter
        if (!empty($roleFilter)) {
            $builder->where('u.role', $roleFilter);
        }

        // Apply status filter
        if (!empty($statusFilter)) {
            $builder->where('u.status', $statusFilter);
        }

        $total = $builder->countAllResults(false);

        $builder->orderBy('u.created_at', 'DESC')->limit($length, $offset);
        $users = $builder->get()->getResultArray();

        // Threshold online: 5 menit (300 detik)
        $onlineThreshold = 300;

        $data = [];
        foreach ($users as $user) {
            $lastSeenAt  = $user['last_seen_at'];
            $isOnline    = false;
            $lastSeenStr = 'Belum pernah';

            if (!empty($lastSeenAt)) {
                $seconds = (int)$user['seconds_since_last_seen'];
                $isOnline = ($seconds >= 0 && $seconds <= $onlineThreshold);
                
                $lastSeenTs  = strtotime($lastSeenAt);
                $lastSeenStr = tanggal_indo('d M Y, H:i', $lastSeenTs);
            }

            $data[] = [
                'id'           => $user['id'],
                'username'     => esc($user['username']),
                'email'        => esc($user['email'] ?? '-'),
                'role'         => esc($user['role']),
                'status'       => esc($user['status']),
                'created_at'   => tanggal_indo('d M Y', strtotime($user['created_at'])),
                'foto_profil'  => (!empty($user['foto_profil'])) ? $user['foto_profil'] : null,
                'is_online'    => $isOnline,
                'last_seen_at' => $lastSeenStr,
            ];
        }

        return $this->response->setJSON([
            'success'     => true,
            'data'        => $data,
            'total'       => $total,
            'total_pages' => $length > 0 ? (int) ceil($total / $length) : 1,
            'current_page'=> $page,
        ]);
    }

    public function create()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        return view('Admin/users/create', ['title' => 'Tambah Pengguna | Website Desa Bonto Marannu']);
    }

    public function edit($id)
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        $userModel    = new UserModel();
        $profileModel = new UserProfileModel();
        $user         = $userModel->find($id);

        if (!$user) {
            return redirect()->to('/admin/akun')->with('error', 'User tidak ditemukan.');
        }

        return view('Admin/users/edit', [
            'title'   => 'Edit Pengguna | Website Desa Bonto Marannu',
            'user'    => $user,
            'profile' => $profileModel->find($id),
        ]);
    }

    public function store()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        $username        = trim($this->request->getPost('username') ?? '');
        $email           = trim($this->request->getPost('email') ?? '');
        $password        = $this->request->getPost('password');
        $confirmPassword = $this->request->getPost('confirm_password');

        if ($username === '') {
            return redirect()->back()->withInput()->with('error', 'Username wajib diisi.');
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Format email tidak valid.');
        }

        // Validasi password
        if (!$password || strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Password minimal 6 karakter.');
        }

        if ($password !== $confirmPassword) {
            return redirect()->back()->withInput()->with('error', 'Password dan konfirmasi password tidak sama.');
        }

        $userModel    = new UserModel();
        $profileModel = new UserProfileModel();

        // Cek duplikat username dan email
        $existingUsername = $userModel->where('username', $username)->first();
        $existingEmail    = $userModel->where('email', $email)->first();

        if ($existingUsername && $existingEmail) {
            return redirect()->back()->withInput()->with('error', 'Username dan email ini sudah digunakan oleh akun lain.');
        }
        if ($existingUsername) {
            return redirect()->back()->withInput()->with('error', 'Username ini sudah digunakan oleh akun lain.');
        }
        if ($existingEmail) {
            return redirect()->back()->withInput()->with('error', 'Email ini sudah digunakan oleh akun lain.');
        }

        // Validasi foto profil sebelum insert ke database
        $file = $this->request->getFile('foto_profil');
        $hasPhoto = ($file && $file->isValid() && !$file->hasMoved());
        if ($hasPhoto) {
            helper('upload');
            $error = validate_image_upload($file);
            if ($error !== null) {
                return redirect()->back()->withInput()->with('error', 'Foto profil: ' . $error);
            }
        }

        try {
            $userId = $userModel->insert([
                'username'      => $username,
                'email'         => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role'          => $this->request->getPost('role') ?: 'user',
                'status'        => $this->request->getPost('status') ?: 'aktif',
                'is_verified'   => 1,
            ], true);

            $profileData = [
                'user_id'      => $userId,
                'nama_lengkap' => $this->request->getPost('nama_lengkap'),
            ];

            if ($hasPhoto) {
                $this->ensureUploadPath(FCPATH . 'uploads/profile');
                $path = $this->uploadToWebp($file, 'uploads/profile');
                if ($path === null) {
                    $userModel->delete($userId, true);
                    return redirect()->back()->withInput()->with('error', 'Gagal memproses foto profil. Pastikan file adalah gambar yang valid.');
                }
                $profileData['foto_profil'] = $path;
            }

            $profileModel->insert($profileData);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal membuat akun baru: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Gagal membuat akun baru. Pastikan username dan email belum digunakan.');
        }

        return redirect()->to('/admin/akun')->with('success', 'Akun baru berhasil dibuat.');
    }

    public function update($id)
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        $userModel = new UserModel();
        $profileModel = new UserProfileModel();
        $user = $userModel->find($id);
        if (!$user) {
            return redirect()->back()->with('error', 'User tidak ditemukan.');
        }

        $newUsername = trim($this->request->getPost('username') ?? '') ?: $user['username'];
        $newEmail    = trim($this->request->getPost('email') ?? '') ?: $user['email'];
        $nik         = trim($this->request->getPost('nik') ?? '');

        // Akun NIK tidak punya email, jadi boleh tetap kosong.
        if ($newEmail !== null && !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Format email tidak valid.');
        }

        // Cek duplikat username & email (kecuali akun ini sendiri)
        $existingUsername = $userModel->where('username', $newUsername)->where('id !=', $id)->first();
        $existingEmail    = $newEmail === null ? null : $userModel->where('email', $newEmail)->where('id !=', $id)->first();

        if ($existingUsername && $existingEmail) {
            return redirect()->back()->withInput()->with('error', 'Username dan email ini sudah digunakan oleh akun lain.');
        }
        if ($existingUsername) {
            return redirect()->back()->withInput()->with('error', 'Username ini sudah digunakan oleh akun lain.');
        }
        if ($existingEmail) {
            return redirect()->back()->withInput()->with('error', 'Email ini sudah digunakan oleh akun lain.');
        }

        // Cek duplikat NIK (kecuali akun ini sendiri)
        if ($profileModel->isNikTaken($nik, (int) $id)) {
            return redirect()->back()->withInput()->with('error', 'NIK ini sudah digunakan oleh akun lain.');
        }

        // Update user data
        $userData = [
            'username' => $newUsername,
            'email'    => $newEmail,
            'role'     => $this->request->getPost('role') ?: $user['role'],
            'status'   => $this->request->getPost('status') ?: $user['status'],
        ];

        // Update profile data
        $jenisKelamin = $this->request->getPost('jenis_kelamin');
        $profileData = [
            'nama_lengkap'  => $this->request->getPost('nama_lengkap'),
            'jenis_kelamin' => in_array($jenisKelamin, ['Laki-laki', 'Perempuan']) ? $jenisKelamin : null,
            'tempat_lahir'  => $this->request->getPost('tempat_lahir'),
            'tanggal_lahir' => $this->request->getPost('tanggal_lahir'),
            'agama'         => $this->request->getPost('agama'),
            'pekerjaan'     => $this->request->getPost('pekerjaan'),
            'nik'           => $nik !== '' ? $nik : null,
            'alamat'        => $this->request->getPost('alamat'),
        ];

        // Handle foto profil upload
        $file = $this->request->getFile('foto_profil');
        if ($file && $file->isValid()) {
            // Aturan yang sama dengan saat membuat akun: JPG/PNG, maksimal 1 MB, isi berkas diperiksa
            helper('upload');
            $error = validate_image_upload($file);
            if ($error !== null) {
                return redirect()->back()->withInput()->with('error', 'Foto profil: ' . $error);
            }

            $path = FCPATH . 'uploads/profile';
            $this->ensureUploadPath($path);
            
            // Upload file sementara
            $tempName = $file->getRandomName();
            $file->move($path, $tempName);
            $tempPath = $path . '/' . $tempName;
            
            // Convert ke WebP
            $image = \Config\Services::image();
            $webpName = pathinfo($tempName, PATHINFO_FILENAME) . '.webp';
            $webpPath = $path . '/' . $webpName;
            
            try {
                $image->withFile($tempPath)
                    ->convert(IMAGETYPE_WEBP)
                    ->save($webpPath, 85); // Quality 85
                
                // Hapus file sementara
                if (file_exists($tempPath)) {
                    @unlink($tempPath);
                }

                $profileData['foto_profil'] = 'uploads/profile/' . $webpName;
            } catch (\Exception $e) {
                // Jika konversi gagal, hapus file sementara
                if (file_exists($tempPath)) {
                    @unlink($tempPath);
                }
                return redirect()->back()->withInput()->with('error', 'Gagal memproses gambar. Pastikan file adalah gambar yang valid.');
            }
        }

        try {
            $userModel->update($id, $userData);

            $profile = $profileModel->find($id);
            if ($profile) {
                $profileModel->update($id, $profileData);
            } else {
                $profileData['user_id'] = $id;
                $profileModel->insert($profileData);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memperbarui akun ID ' . $id . ': ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui akun. Pastikan username, email, dan NIK belum digunakan akun lain.');
        }

        // Foto lama dihapus hanya kalau profil memang sudah menunjuk ke foto yang baru
        $fotoLama = $profile['foto_profil'] ?? null;
        if ($fotoLama && ($profileModel->find($id)['foto_profil'] ?? null) !== $fotoLama) {
            hapus_berkas_upload($fotoLama);
        }

        return redirect()->back()->with('success', 'Akun diperbarui.');
    }

    public function changePassword($id)
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        $userModel = new UserModel();
        $user = $userModel->find($id);
        
        if (!$user) {
            return redirect()->back()->with('error', 'User tidak ditemukan.');
        }

        $newPassword = $this->request->getPost('new_password');
        $confirmPassword = $this->request->getPost('confirm_password');

        // Validasi password baru dan konfirmasi
        if ($newPassword !== $confirmPassword) {
            return redirect()->back()->with('error', 'Password baru dan konfirmasi password tidak sama.');
        }

        // Validasi panjang password baru
        if (strlen($newPassword) < 6) {
            return redirect()->back()->with('error', 'Password baru minimal 6 karakter.');
        }

        // Update password
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $userModel->update($id, [
            'password_hash' => $hash,
        ]);
        if ((int) $id === (int) $this->currentUser['id']) {
            $this->keepSessionAfterPasswordChange($hash);
        }

        return redirect()->back()->with('success', 'Password berhasil diubah.');
    }

    public function delete($id)
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        // Cegah admin menghapus akunnya sendiri
        if ((int) $id === (int) $this->currentUser['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $userModel = new UserModel();
        $user = $userModel->find($id);

        if (!$user) {
            return redirect()->back()->with('error', 'Akun tidak ditemukan.');
        }

        // Dikumpulkan sebelum akun dihapus: sesudahnya baris yang berelasi sudah tidak ada
        $cleanup   = new AccountCleanup();
        $milikAkun = $cleanup->kumpulkan((int) $id);

        try {
            $userModel->delete($id);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal menghapus akun ID ' . $id . ': ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal menghapus akun karena masih terkait dengan data lain.');
        }

        try {
            $cleanup->bersihkan($milikAkun);
        } catch (\Throwable $e) {
            log_message('error', 'Akun ID ' . $id . ' terhapus, tetapi sisa datanya gagal dibersihkan: ' . $e->getMessage());
        }

        // Jangan back(): tombol hapus juga ada di halaman edit akun yang baru saja dihapus
        return redirect()->to('/admin/akun')->with('success', "Akun \"{$user['username']}\" berhasil dihapus.");
    }

    public function toggleStatus($id)
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        // Cegah admin menonaktifkan akunnya sendiri
        if ((int) $id === (int) $this->currentUser['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $userModel = new UserModel();
        $user = $userModel->find($id);

        if (!$user) {
            return redirect()->back()->with('error', 'Akun tidak ditemukan.');
        }

        $newStatus = ($user['status'] === 'aktif') ? 'nonaktif' : 'aktif';
        $userModel->update($id, ['status' => $newStatus]);

        $label = $newStatus === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';
        return redirect()->back()->with('success', "Akun \"{$user['username']}\" berhasil {$label}.");
    }
}


