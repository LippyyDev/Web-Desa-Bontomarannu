<?php

namespace App\Models;

use App\Libraries\DataCipher;
use App\Libraries\WargaData;
use CodeIgniter\Model;

/**
 * Tabel data_warga. Semua data pribadi tersimpan terenkripsi di kolom data_enc;
 * gunakan method di sini (bukan insert/find langsung) supaya enkripsinya ikut.
 */
class DataWargaModel extends Model
{
    protected $table         = 'data_warga';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['nik_hash', 'kk_hash', 'data_enc', 'created_by'];
    protected $useTimestamps = true;

    private ?DataCipher $cipher = null;

    /**
     * Simpan data yang sudah lolos WargaData::normalize(). Kembalikan ID-nya.
     */
    public function saveWarga(array $data, ?int $id = null, ?int $adminId = null): int
    {
        $data = array_intersect_key($data, WargaData::FIELDS);
        $row  = [
            'nik_hash' => $this->cipher()->hash($data['nik']),
            'kk_hash'  => $this->cipher()->hash($data['no_kk']),
            'data_enc' => $this->cipher()->encrypt(json_encode($data, JSON_THROW_ON_ERROR)),
        ];

        if ($id !== null) {
            $this->update($id, $row);

            return $id;
        }

        $row['created_by'] = $adminId;

        return (int) $this->insert($row, true);
    }

    public function findWarga(int $id): ?array
    {
        $row = $this->find($id);

        return $row ? $this->unpack($row) : null;
    }

    public function findByNik(string $nik): ?array
    {
        $row = $this->where('nik_hash', $this->cipher()->hash($nik))->first();

        return $row ? $this->unpack($row) : null;
    }

    /**
     * @return list<array>
     */
    public function findByKk(string $noKk): array
    {
        $rows = $this->where('kk_hash', $this->cipher()->hash($noKk))->findAll();

        return array_map($this->unpack(...), $rows);
    }

    public function isNikUsed(string $nik, int $exceptId = 0): bool
    {
        return $this->where('nik_hash', $this->cipher()->hash($nik))
            ->where('id !=', $exceptId)
            ->countAllResults() > 0;
    }

    /**
     * Seluruh warga, sudah didekripsi. Cukup cepat untuk skala satu desa (ribuan baris).
     *
     * @return list<array>
     */
    public function allWarga(): array
    {
        return array_map($this->unpack(...), $this->orderBy('id')->findAll());
    }

    /**
     * Tambah atau perbarui (berdasarkan NIK) dari baris import.
     * Kolom yang kosong di file tidak menghapus isi yang sudah ada.
     *
     * @param array<int,array<string,string>> $rows  nomor baris Excel => data
     *
     * @return array{added:int, updated:int, errors:list<string>}
     */
    public function importRows(array $rows, ?int $adminId): array
    {
        $result = ['added' => 0, 'updated' => 0, 'errors' => []];
        $seen   = [];

        $this->db->transStart();
        foreach ($rows as $line => $row) {
            $filled   = array_filter($row, static fn ($value): bool => trim((string) $value) !== '');
            $nik      = str_replace([' ', "'"], '', (string) ($filled['nik'] ?? ''));
            $existing = preg_match('/^\d{16}$/', $nik) ? $this->findByNik($nik) : null;

            ['data' => $data, 'errors' => $errors] = WargaData::normalize(array_merge($existing ?? [], $filled));

            if (isset($seen[$data['nik']])) {
                $errors[] = "NIK sama dengan baris {$seen[$data['nik']]}.";
            }
            if ($errors !== []) {
                $result['errors'][] = "Baris {$line}: " . implode(' ', $errors);
                continue;
            }

            $seen[$data['nik']] = $line;
            $this->saveWarga($data, $existing['id'] ?? null, $adminId);
            $result[$existing ? 'updated' : 'added']++;
        }
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            return ['added' => 0, 'updated' => 0, 'errors' => ['Gagal menyimpan ke database. Tidak ada data yang diubah.']];
        }

        return $result;
    }

    private function unpack(array $row): array
    {
        $data = json_decode($this->cipher()->decrypt($row['data_enc']), true, 4, JSON_THROW_ON_ERROR);

        return ['id' => (int) $row['id']] + $data + array_fill_keys(array_keys(WargaData::FIELDS), '');
    }

    private function cipher(): DataCipher
    {
        return $this->cipher ??= new DataCipher();
    }
}
