<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Libraries\DataCipher;

class UserProfileModel extends Model
{
    protected $table            = 'user_profiles';
    protected $primaryKey       = 'user_id';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'foto_profil',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'pekerjaan',
        'nik',
        'alamat',
        'created_at',
        'updated_at',
    ];
    protected $useTimestamps    = false;

    // NIK disimpan terenkripsi (+ nik_hash untuk pencarian); di kode tetap terbaca biasa.
    protected $beforeInsert = ['encryptNik'];
    protected $beforeUpdate = ['encryptNik'];
    protected $afterFind    = ['decryptNik'];

    protected function encryptNik(array $event): array
    {
        if (array_key_exists('nik', $event['data'])) {
            $cipher = new DataCipher();
            $nik    = trim((string) $event['data']['nik']);

            $event['data']['nik']      = $nik === '' ? null : $cipher->encrypt($nik);
            $event['data']['nik_hash'] = $nik === '' ? null : $cipher->hash($nik);
        }

        return $event;
    }

    protected function decryptNik(array $event): array
    {
        if (empty($event['data'])) {
            return $event;
        }

        $cipher  = new DataCipher();
        $decrypt = static function (array $row) use ($cipher): array {
            if (!empty($row['nik'])) {
                $row['nik'] = $cipher->decrypt($row['nik']);
            }

            return $row;
        };

        $event['data'] = !empty($event['singleton'])
            ? $decrypt($event['data'])
            : array_map($decrypt, $event['data']);

        return $event;
    }

    /**
     * ID akun pemilik NIK ini, atau null jika belum ada akun yang memakainya.
     */
    public function findUserIdByNik(string $nik): ?int
    {
        $row = $this->builder()
            ->select('user_id')
            ->where('nik_hash', (new DataCipher())->hash($nik))
            ->get()
            ->getRowArray();

        return $row ? (int) $row['user_id'] : null;
    }

    /**
     * Cek apakah NIK sudah dipakai akun lain.
     * Satu NIK hanya boleh dimiliki satu akun.
     *
     * @param string $nik          NIK yang akan dicek (string kosong dianggap tidak dipakai)
     * @param int    $exceptUserId ID akun yang dikecualikan (akun yang sedang diedit)
     */
    public function isNikTaken(string $nik, int $exceptUserId): bool
    {
        $nik = trim($nik);
        if ($nik === '') {
            return false;
        }

        return $this->builder()
            ->where('nik_hash', (new DataCipher())->hash($nik))
            ->where('user_id !=', $exceptUserId)
            ->countAllResults() > 0;
    }
}


