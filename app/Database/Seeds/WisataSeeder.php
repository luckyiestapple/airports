<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

class WisataSeeder extends Seeder
{
    public function run(): void
    {
        $this->db->transBegin();

        try {
            $placeIds = $this->seedPlaces();
            $userIds = $this->seedUsers();
            $this->seedRatings($userIds, $placeIds);

            if (! $this->db->transStatus()) {
                throw new RuntimeException('Wisata seed transaction failed.');
            }

            $this->db->transCommit();
        } catch (Throwable $exception) {
            $this->db->transRollback();

            throw $exception;
        }
    }

    private function seedPlaces(): array
    {
        $places = [
            [
                'place_name' => 'Monumen Nasional',
                'category'   => 'Budaya',
                'city'       => 'Jakarta',
                'price'      => 20000,
            ],
            [
                'place_name' => 'Candi Borobudur',
                'category'   => 'Budaya',
                'city'       => 'Magelang',
                'price'      => 50000,
            ],
            [
                'place_name' => 'Pantai Kuta',
                'category'   => 'Alam',
                'city'       => 'Bali',
                'price'      => 25000,
            ],
        ];
        $ids = [];

        foreach ($places as $place) {
            $existing = $this->db->table('places')
                ->select('place_id')
                ->where('place_name', $place['place_name'])
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $this->db->table('places')->insert($place);
                $id = (int) $this->db->insertID();
            } else {
                $id = (int) $existing['place_id'];
                $this->db->table('places')
                    ->where('place_id', $id)
                    ->update($place);
            }

            $ids[$place['place_name']] = $id;
        }

        return $ids;
    }

    private function seedUsers(): array
    {
        $users = [
            ['location' => 'Semarang, Jawa Tengah', 'age' => 20],
            ['location' => 'Jakarta', 'age' => 28],
        ];
        $ids = [];

        foreach ($users as $user) {
            $existing = $this->db->table('users')
                ->select('user_id')
                ->where('location', $user['location'])
                ->where('age', $user['age'])
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $this->db->table('users')->insert($user);
                $id = (int) $this->db->insertID();
            } else {
                $id = (int) $existing['user_id'];
            }

            $ids[$user['location']] = $id;
        }

        return $ids;
    }

    private function seedRatings(array $userIds, array $placeIds): void
    {
        $ratings = [
            [
                'user_id'      => $userIds['Semarang, Jawa Tengah'],
                'place_id'     => $placeIds['Monumen Nasional'],
                'place_rating' => 5,
            ],
            [
                'user_id'      => $userIds['Jakarta'],
                'place_id'     => $placeIds['Pantai Kuta'],
                'place_rating' => 4,
            ],
        ];

        foreach ($ratings as $rating) {
            $existing = $this->db->table('ratings')
                ->select('rating_id')
                ->where('user_id', $rating['user_id'])
                ->where('place_id', $rating['place_id'])
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $this->db->table('ratings')->insert($rating);
            } else {
                $this->db->table('ratings')
                    ->where('rating_id', $existing['rating_id'])
                    ->update($rating);
            }
        }
    }
}
