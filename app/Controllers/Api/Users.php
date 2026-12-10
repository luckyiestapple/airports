<?php

namespace App\Controllers\Api;

class Users extends AbstractWisataController
{
    protected $modelName = 'App\Models\UserModel';

    protected string $primaryKey = 'user_id';
    protected string $resourceLabel = 'User';
    protected string $listMessage = 'Daftar user';
    protected string $detailMessage = 'Detail user';
    protected string $createMessage = 'User berhasil ditambahkan.';
    protected string $updateMessage = 'User berhasil diperbarui.';
    protected string $orderBy = 'user_id';
    protected array $writableFields = ['location', 'age'];
    protected array $validationRules = [
        'location' => 'required|min_length[3]|max_length[100]',
        'age'      => 'required|integer|greater_than_equal_to[1]',
    ];
    protected array $validationMessages = [
        'location' => [
            'required'   => 'Lokasi wajib diisi.',
            'min_length' => 'Lokasi minimal 3 karakter.',
            'max_length' => 'Lokasi maksimal 100 karakter.',
        ],
        'age' => [
            'required'              => 'Umur wajib diisi.',
            'integer'               => 'Umur harus berupa bilangan bulat.',
            'greater_than_equal_to' => 'Umur minimal 1 tahun.',
        ],
    ];
    protected array $searchFields = ['location'];
    protected array $stringFields = ['location'];
}
