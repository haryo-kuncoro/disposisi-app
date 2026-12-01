<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelSistem extends Migration
{
    public function up(): void
    {
        // Notifikasi
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'judul'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'pesan'      => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'url'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'dibaca_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'dibaca_at']);
        $this->forge->createTable('notifikasi', true);

        // Audit log
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'username'   => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'role'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'aksi'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'modul'      => ['type' => 'VARCHAR', 'constraint' => 40],
            'target_id'  => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'deskripsi'  => ['type' => 'TEXT', 'null' => true],
            'data_lama'  => ['type' => 'MEDIUMTEXT', 'null' => true],
            'data_baru'  => ['type' => 'MEDIUMTEXT', 'null' => true],
            'ip'         => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'url'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'method'     => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('created_at');
        $this->forge->addKey('user_id');
        $this->forge->addKey('modul');
        $this->forge->addKey('aksi');
        $this->forge->createTable('audit_log', true);

        // Pengaturan aplikasi
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kunci'      => ['type' => 'VARCHAR', 'constraint' => 80],
            'nilai'      => ['type' => 'TEXT', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('kunci');
        $this->forge->createTable('pengaturan', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('pengaturan', true);
        $this->forge->dropTable('audit_log', true);
        $this->forge->dropTable('notifikasi', true);
    }
}
