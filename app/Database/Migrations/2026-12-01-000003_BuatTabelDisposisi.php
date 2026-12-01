<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelDisposisi extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'surat_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'parent_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'dari_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kepada_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'instruksi_standar'  => ['type' => 'TEXT', 'null' => true],
            'catatan'            => ['type' => 'TEXT', 'null' => true],
            'prioritas'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
            'batas_waktu'        => ['type' => 'DATE', 'null' => true],
            'status'             => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'menunggu'],
            'dibaca_at'          => ['type' => 'DATETIME', 'null' => true],
            'keputusan_at'       => ['type' => 'DATETIME', 'null' => true],
            'catatan_keputusan'  => ['type' => 'TEXT', 'null' => true],
            'selesai_at'         => ['type' => 'DATETIME', 'null' => true],
            'laporan'            => ['type' => 'TEXT', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('surat_id');
        $this->forge->addKey('parent_id');
        $this->forge->addKey('dari_id');
        $this->forge->addKey('kepada_id');
        $this->forge->addKey('status');
        $this->forge->addKey('batas_waktu');
        $this->forge->addKey('deleted_at');
        $this->forge->createTable('disposisi', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('disposisi', true);
    }
}
