<?php

namespace App\Controllers\Admin;

use App\Controllers\ProtectedController;
use App\Libraries\DataCipher;
use App\Libraries\WargaData;
use App\Libraries\WargaSpreadsheet;
use App\Models\AppSettingModel;
use App\Models\DataWargaModel;
use App\Models\UserModel;
use App\Models\UserProfileModel;

class DataWargaController extends ProtectedController
{
    private const INDEX_URL = '/admin/warga';

    public function index()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        return view('Admin/data_warga/index', [
            'title'   => 'Data Warga | Website Desa Bonto Marannu',
            'nikOnly' => (new AppSettingModel())->isNikOnlyRegistration(),
        ]);
    }

    /**
     * Daftar warga dikelompokkan per No KK (AJAX).
     */
    public function api()
    {
        if ($this->guard(['admin'])) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false]);
        }
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false]);
        }

        $page   = $this->pageParam();
        $length = (int) $this->request->getPost('length');
        $length = in_array($length, [10, 25, 50], true) ? $length : 10;
        $search = trim((string) $this->request->getPost('search'));

        $all    = (new DataWargaModel())->allWarga();
        $groups = WargaData::groupByKk($all);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $digits = preg_match('/^[\d ]{4,}$/', $search) ? str_replace(' ', '', $search) : null;
            $groups = array_values(array_filter($groups, static function (array $group) use ($needle, $digits): bool {
                foreach ($group['anggota'] as $warga) {
                    if (str_contains(mb_strtolower($warga['nama_lengkap']), $needle)) {
                        return true;
                    }
                    if ($digits !== null && (str_contains($warga['nik'], $digits) || str_contains($warga['no_kk'], $digits))) {
                        return true;
                    }
                }

                return false;
            }));
        }

        $totalGroups = count($groups);
        $groups      = array_slice($groups, ($page - 1) * $length, $length);

        return $this->response->setJSON([
            'success'     => true,
            'data'        => $this->markAccounts($groups),
            'total_warga' => count($all),
            'total_kk'    => $totalGroups,
            'total_pages' => max(1, (int) ceil($totalGroups / $length)),
        ]);
    }

    public function create()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        return $this->form(null, []);
    }

    /**
     * Form tambah dengan No KK dan alamat terisi dari anggota keluarga yang dipilih.
     */
    public function addMember($id)
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        $member = (new DataWargaModel())->findWarga((int) $id);
        if (!$member) {
            return redirect()->to(self::INDEX_URL)->with('error', 'Data warga tidak ditemukan.');
        }

        return $this->form(null, ['no_kk' => $member['no_kk'], 'alamat' => $member['alamat']]);
    }

    public function edit($id)
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        $warga = (new DataWargaModel())->findWarga((int) $id);
        if (!$warga) {
            return redirect()->to(self::INDEX_URL)->with('error', 'Data warga tidak ditemukan.');
        }

        return $this->form((int) $id, $warga);
    }

    public function store()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        return $this->persist(null);
    }

    public function update($id)
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        return $this->persist((int) $id);
    }

    public function delete($id)
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        $model = new DataWargaModel();
        if (!$model->findWarga((int) $id)) {
            return redirect()->to(self::INDEX_URL)->with('error', 'Data warga tidak ditemukan.');
        }
        $model->delete((int) $id);

        return redirect()->to(self::INDEX_URL)->with('success', 'Data warga dihapus.');
    }

    /**
     * Toggle "registrasi hanya pakai NIK" (AJAX).
     */
    public function settings()
    {
        if ($this->guard(['admin'])) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false]);
        }
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false]);
        }

        $enabled = $this->request->getPost('nik_only') === '1';
        (new AppSettingModel())->setNikOnlyRegistration($enabled);

        return $this->response->setJSON(['success' => true, 'nik_only' => $enabled]);
    }

    public function template()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        return $this->response->download('template-data-warga.xlsx', (new WargaSpreadsheet())->template(), true);
    }

    public function export()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        $list = [];
        foreach (WargaData::groupByKk((new DataWargaModel())->allWarga()) as $group) {
            array_push($list, ...$group['anggota']);
        }

        log_message('info', 'Admin ID ' . $this->currentUser['id'] . ' mengekspor data warga (' . count($list) . ' baris).');

        return $this->response->download(
            'data-warga-' . date('Ymd-His') . '.xlsx',
            (new WargaSpreadsheet())->export($list),
            true
        );
    }

    public function import()
    {
        if ($redirect = $this->guard(['admin'])) {
            return $redirect;
        }

        $file = $this->request->getFile('file_excel');
        if (!$file || !$file->isValid()) {
            return redirect()->to(self::INDEX_URL)->with('error', 'Pilih file Excel yang akan diimport.');
        }

        helper('upload');
        $error = validate_excel_upload($file);
        if ($error !== null) {
            return redirect()->to(self::INDEX_URL)->with('error', $error);
        }

        $sheet = (new WargaSpreadsheet())->read($file->getTempName());
        if ($sheet['error'] !== null) {
            return redirect()->to(self::INDEX_URL)->with('error', $sheet['error']);
        }

        set_time_limit(180);
        $result = (new DataWargaModel())->importRows($sheet['rows'], (int) $this->currentUser['id']);
        $result['errors'] = array_merge($sheet['errors'], $result['errors']);

        return redirect()->to(self::INDEX_URL)->with('import_result', $result);
    }

    private function form(?int $id, array $warga)
    {
        return view('Admin/data_warga/form', [
            'title' => ($id === null ? 'Tambah' : 'Edit') . ' Data Warga | Website Desa Bonto Marannu',
            'id'    => $id,
            'warga' => $warga,
        ]);
    }

    private function persist(?int $id)
    {
        $model    = new DataWargaModel();
        $existing = $id === null ? null : $model->findWarga($id);
        if ($id !== null && !$existing) {
            return redirect()->to(self::INDEX_URL)->with('error', 'Data warga tidak ditemukan.');
        }

        ['data' => $data, 'errors' => $errors] = WargaData::normalize(
            (array) $this->request->getPost(array_keys(WargaData::FIELDS))
        );

        if ($errors === [] && $model->isNikUsed($data['nik'], $id ?? 0)) {
            $errors[] = 'NIK ini sudah ada di data warga.';
        }
        if ($errors !== []) {
            return redirect()->back()->withInput()->with('error', implode(' ', $errors));
        }

        $model->saveWarga($data, $id, (int) $this->currentUser['id']);

        if ($existing && $existing['nik'] !== $data['nik']) {
            $this->syncAccountNik($existing['nik'], $data['nik']);
        }

        return redirect()->to(self::INDEX_URL)->with('success', $id === null ? 'Data warga ditambahkan.' : 'Data warga diperbarui.');
    }

    /**
     * Kalau admin membetulkan NIK warga yang sudah punya akun NIK, akunnya ikut dibetulkan
     * supaya tetap bisa login.
     */
    private function syncAccountNik(string $oldNik, string $newNik): void
    {
        $profiles = new UserProfileModel();
        $userId   = $profiles->findUserIdByNik($oldNik);
        if ($userId === null || $profiles->isNikTaken($newNik, $userId)) {
            return;
        }

        $user = (new UserModel())->find($userId);
        if ($user && $user['daftar_via'] === 'nik') {
            $profiles->update($userId, ['nik' => $newNik]);
        }
    }

    /**
     * Tandai anggota yang sudah punya akun.
     */
    private function markAccounts(array $groups): array
    {
        $cipher = new DataCipher();
        $hashes = [];
        foreach ($groups as $group) {
            foreach ($group['anggota'] as $warga) {
                $hashes[$warga['nik']] = $cipher->hash($warga['nik']);
            }
        }

        $used = [];
        if ($hashes !== []) {
            $rows = db_connect()->table('user_profiles')
                ->select('nik_hash')
                ->whereIn('nik_hash', array_values($hashes))
                ->get()
                ->getResultArray();
            $used = array_flip(array_column($rows, 'nik_hash'));
        }

        foreach ($groups as &$group) {
            foreach ($group['anggota'] as &$warga) {
                $warga['punya_akun'] = isset($used[$hashes[$warga['nik']]]);
            }
            unset($warga);
        }
        unset($group);

        return $groups;
    }
}
