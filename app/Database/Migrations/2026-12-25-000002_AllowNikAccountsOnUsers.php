<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AllowNikAccountsOnUsers extends Migration
{
    public function up()
    {
        // Akun yang daftar pakai NIK tidak punya email.
        $this->forge->modifyColumn('users', [
            'email' => ['name' => 'email', 'type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
        ]);

        if (!$this->db->fieldExists('daftar_via', 'users')) {
            $this->forge->addColumn('users', [
                'daftar_via' => [
                    'type'       => 'ENUM',
                    'constraint' => ['email', 'nik'],
                    'default'    => 'email',
                    'after'      => 'is_verified',
                ],
            ]);
        }
    }

    public function down()
    {
        // Email sengaja tetap boleh kosong: akun NIK yang sudah ada tidak punya email.
        if ($this->db->fieldExists('daftar_via', 'users')) {
            $this->forge->dropColumn('users', 'daftar_via');
        }
    }
}
