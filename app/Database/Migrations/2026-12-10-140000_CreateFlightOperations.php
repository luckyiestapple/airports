<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFlightOperations extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'aircraft_id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'icao24' => [
                'type'       => 'CHAR',
                'constraint' => 6,
                'null'       => false,
            ],
            'callsign' => [
                'type'       => 'VARCHAR',
                'constraint' => 12,
                'null'       => true,
            ],
            'origin_country' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'category' => [
                'type' => 'SMALLINT',
                'null' => true,
            ],
            'source_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('aircraft_id', 'pk_aircraft_id');
        $this->forge->addUniqueKey('icao24', 'aircraft_icao24_unique');
        $this->forge->createTable('aircraft');

        $this->forge->addField([
            'schedule_id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'flight_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'null'       => false,
            ],
            'aircraft_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'origin_airport' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'null'       => false,
            ],
            'destination_airport' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'null'       => false,
            ],
            'departure_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'arrival_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'scheduled',
                'null'       => false,
            ],
            'source_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('schedule_id', 'pk_flight_schedules_id');
        $this->forge->addKey('aircraft_id', false, false, 'flight_schedules_aircraft_id_index');
        $this->forge->addForeignKey(
            'aircraft_id',
            'aircraft',
            'aircraft_id',
            'CASCADE',
            'RESTRICT',
            'fk_flight_schedules_aircraft_id'
        );
        $this->forge->createTable('flight_schedules');
    }

    public function down(): void
    {
        $this->forge->dropTable('flight_schedules', true);
        $this->forge->dropTable('aircraft', true);
    }
}