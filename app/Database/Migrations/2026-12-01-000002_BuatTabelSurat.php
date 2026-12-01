<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelSurat extends Migration
{
    public function up(): void
    {
        // Kategori / klasifikasi surat
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kode'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('deleted_at');
        $this->forge->createTable('kategori', true);

        // Surat masuk
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nomor_agenda'  => ['type' => 'VARCHAR', 'constraint' => 40],
            'nomor_surat'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'tanggal_surat' => ['type' => 'DATE'],
            'tanggal_terima'=> ['type' => 'DATE'],
            'asal_surat'    => ['type' => 'VARCHAR', 'constraint' => 200],
            'perihal'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'ringkasan'     => ['type' => 'TEXT', 'null' => true],
            'kategori_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'sifat'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'biasa'],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'baru'],
            'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('nomor_agenda');
        $this->forge->addKey('tanggal_terima');
        $this->forge->addKey('status');
        $this->forge->addKey('sifat');
        $this->forge->addKey('created_by');
        $this->forge->addKey('deleted_at');
        $this->forge->createTable('surat', true);

        // Lampiran / berkas surat (file fisik di WRITEPATH/uploads)
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'surat_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama_asli'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'path'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'ukuran'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'hash'        => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'uploaded_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('surat_id');
        $this->forge->addKey('deleted_at');
        $this->forge->createTable('lampiran', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('lampiran', true);
        $this->forge->dropTable('surat', true);
        $this->forge->dropTable('kategori', true);
    }
}
