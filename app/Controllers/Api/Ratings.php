<?php

namespace App\Controllers\Api;

class Ratings extends AbstractWisataController
{
    protected $modelName = 'App\Models\RatingModel';

    protected string $primaryKey = 'rating_id';
    protected string $resourceLabel = 'Rating';
    protected string $listMessage = 'Daftar rating wisata';
    protected string $detailMessage = 'Detail rating wisata';
    protected string $createMessage = 'Rating berhasil ditambahkan.';
    protected string $updateMessage = 'Rating berhasil diperbarui.';
    protected string $orderBy = 'rating_id';
    protected array $writableFields = ['user_id', 'place_id', 'place_rating'];
    protected array $validationRules = [
        'user_id'      => 'required|integer|greater_than_equal_to[1]',
        'place_id'     => 'required|integer|greater_than_equal_to[1]',
        'place_rating' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[5]',
    ];
    protected array $validationMessages = [
        'user_id' => [
            'required'              => 'User wajib dipilih.',
            'integer'               => 'user_id harus berupa bilangan bulat.',
            'greater_than_equal_to' => 'user_id harus berupa bilangan bulat positif.',
        ],
        'place_id' => [
            'required'              => 'Tempat wisata wajib dipilih.',
            'integer'               => 'place_id harus berupa bilangan bulat.',
            'greater_than_equal_to' => 'place_id harus berupa bilangan bulat positif.',
        ],
        'place_rating' => [
            'required'              => 'Rating wajib diisi.',
            'integer'               => 'Rating harus berupa bilangan bulat.',
            'greater_than_equal_to' => 'Rating minimal 1.',
            'less_than_equal_to'    => 'Rating maksimal 5.',
        ],
    ];
    protected array $searchFields = [];

    protected function validateExtra(array $data, ?int $id): array
    {
        $errors = [];
        $db = db_connect();

        if (
            $db->table('users')
                ->where('user_id', (int) $data['user_id'])
                ->countAllResults() === 0
        ) {
            $errors['user_id'] = 'User tidak ditemukan.';
        }

        if (
            $db->table('places')
                ->where('place_id', (int) $data['place_id'])
                ->countAllResults() === 0
        ) {
            $errors['place_id'] = 'Tempat wisata tidak ditemukan.';
        }

        return $errors;
    }
}
