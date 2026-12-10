<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

class PilotSeeder extends Seeder
{
    public function run(): void
    {
        $this->db->transBegin();

        try {
            $this->seedCountries();
            $rankId = $this->seedRank();
            $this->seedPilots($rankId);

            if (! $this->db->transStatus()) {
                throw new RuntimeException('Pilot seed transaction failed.');
            }

            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function seedCountries(): void
    {
        $countries = [
            ['country_code' => 'IT', 'country_name' => 'Italy'],
            ['country_code' => 'ID', 'country_name' => 'Indonesia'],
            ['country_code' => 'DE', 'country_name' => 'Germany'],
        ];

        foreach ($countries as $country) {
            $existing = $this->db->table('countries')
                ->where('country_code', $country['country_code'])
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $this->db->table('countries')->insert($country);
            } else {
                $this->db->table('countries')
                    ->where('id', $existing['id'])
                    ->update(['country_name' => $country['country_name']]);
            }
        }
    }

    private function seedRank(): int
    {
        $rank = $this->db->table('ranks')
            ->where('rank_name', 'Garuda Supreme')
            ->get()
            ->getRowArray();

        if ($rank !== null) {
            return (int) $rank['id'];
        }

        $this->db->table('ranks')->insert(['rank_name' => 'Garuda Supreme']);

        return (int) $this->db->insertID();
    }

    private function seedPilots(int $rankId): void
    {
        $countryIds = array_column(
            $this->db->table('countries')
                ->select('id, country_code')
                ->whereIn('country_code', ['IT', 'ID', 'DE'])
                ->get()
                ->getResultArray(),
            'id',
            'country_code'
        );

        $pilots = [
            ['GVG024', 'Raiii', 'IT', 1096, 961255],
            ['GVG114', 'Rulizal Al Hafizh', 'ID', 1205, 574190],
            ['GVG122', 'Farel Akasya', 'ID', 206, 522750],
            ['GVG132', 'Mochamad fachri', 'ID', 368, 403526],
            ['GVG008', 'Astralis', 'DE', 161, 401444],
            ['GVG012', 'Fadzlan Ferdiansyah', 'ID', 277, 393687],
            ['GVG104', 'Muhammad Fauzan', 'ID', 246, 383765],
            ['GVG002', 'Aditprtm', 'ID', 142, 324841],
            ['GVG174', 'I Gede Wirya', 'ID', 288, 303105],
            ['GVG137', 'Darmawan', 'ID', 673, 293724],
        ];

        foreach ($pilots as [$pilotId, $name, $countryCode, $pireps, $minutes]) {
            $row = [
                'pilot_id'       => $pilotId,
                'name'           => $name,
                'country_id'     => (int) $countryIds[$countryCode],
                'pirep_filed'    => $pireps,
                'flight_minutes' => $minutes,
                'rank_id'        => $rankId,
            ];

            $existing = $this->db->table('pilots')
                ->select('id')
                ->where('pilot_id', $pilotId)
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $this->db->table('pilots')->insert($row);
            } else {
                $this->db->table('pilots')
                    ->where('id', $existing['id'])
                    ->update($row);
            }
        }
    }
}
