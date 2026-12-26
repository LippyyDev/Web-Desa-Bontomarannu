<?php

namespace App\Database\Migrations;

use App\Libraries\DataCipher;
use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Enkripsi NIK yang sudah tersimpan di user_profiles.
 */
class EncryptProfileNik extends Migration
{
    public function up()
    {
        $cipher = new DataCipher();
        $cipher->hash('cek-kunci'); // gagal di sini (sebelum mengubah tabel) kalau kunci belum ada

        $duplicate = $this->db->query(
            "SELECT COUNT(*) AS n FROM (SELECT TRIM(nik) AS v FROM user_profiles WHERE TRIM(IFNULL(nik, '')) <> '' GROUP BY v HAVING COUNT(*) > 1) d"
        )->getRow()->n;
        if ((int) $duplicate > 0) {
            throw new RuntimeException('Ada NIK ganda di user_profiles. Rapikan dulu (satu NIK satu akun), lalu jalankan migrasi lagi.');
        }

        if (!$this->db->fieldExists('nik_hash', 'user_profiles')) {
            $this->forge->addColumn('user_profiles', [
                'nik_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true, 'after' => 'nik'],
            ]);
        }

        $this->dropUniqueIndexOn('nik');

        $this->forge->modifyColumn('user_profiles', [
            'nik' => ['name' => 'nik', 'type' => 'TEXT', 'null' => true],
        ]);

        $rows = $this->db->table('user_profiles')->select('user_id, nik')->where('nik IS NOT NULL')->get()->getResultArray();
        foreach ($rows as $row) {
            $nik = trim($cipher->decrypt((string) $row['nik']));

            $this->db->table('user_profiles')
                ->set('nik', $nik === '' ? null : $cipher->encrypt($nik))
                ->set('nik_hash', $nik === '' ? null : $cipher->hash($nik))
                ->set('updated_at', 'updated_at', false)
                ->where('user_id', $row['user_id'])
                ->update();
        }

        if (!$this->hasIndex('uk_profiles_nik_hash')) {
            $this->db->query('ALTER TABLE user_profiles ADD UNIQUE KEY uk_profiles_nik_hash (nik_hash)');
        }
    }

    public function down()
    {
        $cipher = new DataCipher();
        $rows   = $this->db->table('user_profiles')->select('user_id, nik')->where('nik IS NOT NULL')->get()->getResultArray();
        foreach ($rows as $row) {
            $this->db->table('user_profiles')
                ->set('nik', $cipher->decrypt((string) $row['nik']))
                ->set('updated_at', 'updated_at', false)
                ->where('user_id', $row['user_id'])
                ->update();
        }

        if ($this->db->fieldExists('nik_hash', 'user_profiles')) {
            $this->forge->dropColumn('user_profiles', 'nik_hash');
        }
        $this->forge->modifyColumn('user_profiles', [
            'nik' => ['name' => 'nik', 'type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
        ]);
        $this->db->query('ALTER TABLE user_profiles ADD UNIQUE KEY uk_profiles_nik (nik)');
    }

    private function dropUniqueIndexOn(string $field): void
    {
        foreach ($this->db->getIndexData('user_profiles') as $index) {
            if ($index->type === 'UNIQUE' && $index->fields === [$field]) {
                $this->db->query('ALTER TABLE user_profiles DROP INDEX `' . $index->name . '`');
            }
        }
    }

    private function hasIndex(string $name): bool
    {
        return array_key_exists($name, $this->db->getIndexData('user_profiles'));
    }
}
