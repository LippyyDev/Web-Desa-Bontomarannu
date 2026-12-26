<?php

namespace App\Models;

use CodeIgniter\Model;

class AppSettingModel extends Model
{
    public const REGISTRASI_NIK_SAJA = 'registrasi_nik_saja';

    protected $table            = 'app_settings';
    protected $primaryKey       = 'setting_key';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $allowedFields    = ['setting_key', 'setting_value', 'updated_at'];
    protected $useTimestamps    = false;

    public function isNikOnlyRegistration(): bool
    {
        $row = $this->find(self::REGISTRASI_NIK_SAJA);

        return $row !== null && $row['setting_value'] === '1';
    }

    public function setNikOnlyRegistration(bool $enabled): void
    {
        $this->db->table($this->table)->replace([
            'setting_key'   => self::REGISTRASI_NIK_SAJA,
            'setting_value' => $enabled ? '1' : '0',
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
    }
}
