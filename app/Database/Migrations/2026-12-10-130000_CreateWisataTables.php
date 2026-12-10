<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class CreateWisataTables extends Migration
{
    public function up(): void
    {
        $this->assertSupportedDriver();

        $this->forge->addField([
            'place_id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'place_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => false,
            ],
            'category' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
            ],
            'city' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
            ],
            'price' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
                'null'       => false,
            ],
        ]);
        $this->forge->addKey('place_id', true);
        $this->forge->addUniqueKey('place_name', 'places_name_unique');
        $this->forge->createTable('places');

        $this->forge->addField([
            'user_id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'location' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'age' => [
                'type' => 'INT',
                'null' => false,
            ],
        ]);
        $this->forge->addKey('user_id', true);
        $this->forge->createTable('users');

        $this->forge->addField([
            'rating_id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'user_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'place_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'place_rating' => [
                'type' => 'INT',
                'null' => false,
            ],
        ]);
        $this->forge->addKey('rating_id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('place_id');
        $this->forge->addForeignKey(
            'user_id',
            'users',
            'user_id',
            'CASCADE',
            'RESTRICT',
            'fk_ratings_user_id'
        );
        $this->forge->addForeignKey(
            'place_id',
            'places',
            'place_id',
            'CASCADE',
            'RESTRICT',
            'fk_ratings_place_id'
        );
        $this->forge->createTable('ratings');
    }

    public function down(): void
    {
        $this->assertSupportedDriver();

        $this->forge->dropTable('ratings', true);
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('places', true);
    }

    private function assertSupportedDriver(): void
    {
        if (! in_array($this->db->DBDriver, ['MySQLi', 'Postgre'], true)) {
            throw new RuntimeException(
                'Wisata schema migration supports MySQLi and PostgreSQL only.'
            );
        }
    }
}
