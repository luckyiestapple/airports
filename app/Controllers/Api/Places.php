<?php

namespace App\Controllers\Api;

class Places extends AbstractWisataController
{
    protected $modelName = 'App\Models\PlaceModel';

    protected string $primaryKey = 'place_id';
    protected string $resourceLabel = 'Tempat wisata';
    protected string $listMessage = 'Daftar tempat wisata';
    protected string $detailMessage = 'Detail tempat wisata';
    protected string $createMessage = 'Tempat wisata berhasil ditambahkan.';
    protected string $updateMessage = 'Tempat wisata berhasil diperbarui.';
    protected string $orderBy = 'place_id';
    protected array $writableFields = ['place_name', 'category', 'city', 'price'];
    protected array $validationRules = [
        'place_name' => 'required|min_length[3]|max_length[150]',
        'category'   => 'required|max_length[50]',
        'city'       => 'required|max_length[50]',
        'price'      => 'required|numeric|greater_than_equal_to[0]',
    ];
    protected array $validationMessages = [
        'place_name' => [
            'required'   => 'Nama tempat wisata wajib diisi.',
            'min_length' => 'Nama tempat wisata minimal 3 karakter.',
            'max_length' => 'Nama tempat wisata maksimal 150 karakter.',
        ],
        'category' => [
            'required'   => 'Kategori wajib diisi.',
            'max_length' => 'Kategori maksimal 50 karakter.',
        ],
        'city' => [
            'required'   => 'Kota wajib diisi.',
            'max_length' => 'Kota maksimal 50 karakter.',
        ],
        'price' => [
            'required'              => 'Harga tiket wajib diisi.',
            'numeric'               => 'Harga tiket harus berupa angka.',
            'greater_than_equal_to' => 'Harga tiket tidak boleh negatif (minimal 0).',
        ],
    ];
    protected array $searchFields = ['place_name', 'category', 'city'];
    protected array $stringFields = ['place_name', 'category', 'city'];

    protected function validateExtra(array $data, ?int $id): array
    {
        $existing = db_connect()->table('places')
            ->select('place_id')
            ->where('place_name', $data['place_name'])
            ->get()
            ->getRowArray();

        if ($existing !== null && (int) $existing['place_id'] !== $id) {
            return ['place_name' => 'Nama tempat wisata sudah digunakan.'];
        }

        return [];
    }
}
