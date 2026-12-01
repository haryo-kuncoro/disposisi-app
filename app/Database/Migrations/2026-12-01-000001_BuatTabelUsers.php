<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BuatTabelUsers extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama'                 => ['type' => 'VARCHAR', 'constraint' => 150],
            'username'             => ['type' => 'VARCHAR', 'constraint' => 50],
            'email'                => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'password'             => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'                 => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'operator'],
            'jabatan'              => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'nip'                  => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'unit_kerja'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'telepon'              => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'is_active'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'must_change_password' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'failed_attempts'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'locked_until'         => ['type' => 'DATETIME', 'null' => true],
            'last_login'           => ['type' => 'DATETIME', 'null' => true],
            'last_ip'              => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('username');
        $this->forge->addKey('role');
        $this->forge->addKey('deleted_at');
        $this->forge->createTable('users', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('users', true);
    }
}
