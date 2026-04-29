<?php

namespace Tests\Support\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDynamicColumnConfigsTable extends Migration
{
    protected $DBGroup = 'tests';
    protected $table = 'dynamic_column_configs';

    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INTEGER', 'auto_increment' => true],
            'config_key' => ['type' => 'VARCHAR', 'constraint' => 50],
            'column_key' => ['type' => 'VARCHAR', 'constraint' => 50],
            'column_label_en' => ['type' => 'VARCHAR', 'constraint' => 100],
            'column_label_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'group_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'DEFAULT'],
            'data_field' => ['type' => 'VARCHAR', 'constraint' => 100],
            'is_active' => ['type' => 'INTEGER', 'default' => 1],
            'color_hex' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => '#000000'],
            'sort_order' => ['type' => 'INTEGER', 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['config_key', 'column_key'], 'unique_config_column');
        $this->forge->addKey(['config_key', 'is_active'], false, false, 'idx_config_active');
        $this->forge->addKey(['config_key', 'group_code'], false, false, 'idx_group');

        $this->forge->createTable($this->table);
    }

    public function down()
    {
        $this->forge->dropTable($this->table);
    }
}
