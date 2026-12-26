<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDataWargaTable extends Migration
{
    public function up()
    {
        // Seluruh data pribadi ada di data_enc (terenkripsi).
        // nik_hash & kk_hash hanya sidik jari untuk pencarian dan pengelompokan.
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'nik_hash'   => ['type' => 'CHAR', 'constraint' => 64],
            'kk_hash'    => ['type' => 'CHAR', 'constraint' => 64],
            'data_enc'   => ['type' => 'TEXT'],
            'created_by' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('nik_hash');
        $this->forge->addKey('kk_hash');
        $this->forge->createTable('data_warga', true);

        $this->forge->addField([
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 64],
            'setting_value' => ['type' => 'VARCHAR', 'constraint' => 255],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('setting_key');
        $this->forge->createTable('app_settings', true);
    }

    public function down()
    {
        $this->forge->dropTable('data_warga', true);
        $this->forge->dropTable('app_settings', true);
    }
}
