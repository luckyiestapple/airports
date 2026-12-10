<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class SetPilotMetricDefaults extends Migration
{
    public function up(): void
    {
        $this->assertSupportedDriver();

        $this->db->query(
            'ALTER TABLE pilots
                ALTER COLUMN pirep_filed SET DEFAULT 0,
                ALTER COLUMN flight_minutes SET DEFAULT 0'
        );
    }

    public function down(): void
    {
        $this->assertSupportedDriver();

        $this->db->query(
            'ALTER TABLE pilots
                ALTER COLUMN pirep_filed DROP DEFAULT,
                ALTER COLUMN flight_minutes DROP DEFAULT'
        );
    }

    private function assertSupportedDriver(): void
    {
        if (! in_array($this->db->DBDriver, ['MySQLi', 'Postgre'], true)) {
            throw new RuntimeException(
                'Pilot metric defaults migration supports MySQLi and PostgreSQL only.'
            );
        }
    }
}
