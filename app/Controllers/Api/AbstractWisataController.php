<?php

namespace App\Controllers\Api;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\RESTful\ResourceController;

abstract class AbstractWisataController extends ResourceController
{
    protected $format = 'json';

    protected string $primaryKey;
    protected string $resourceLabel;
    protected string $listMessage;
    protected string $detailMessage;
    protected string $createMessage;
    protected string $updateMessage;
    protected string $orderBy;
    protected array $writableFields = [];
    protected array $validationRules = [];
    protected array $validationMessages = [];
    protected array $searchFields = [];
    protected array $stringFields = [];
    protected bool $searchNumericId = false;

    public function index()
    {
        $query = $this->request->getGet('q');

        if ($query !== null && ! is_string($query)) {
            return $this->fail('q harus berupa teks.', 400);
        }

        $query = trim((string) $query);

        if (strlen($query) > 100) {
            return $this->fail('q maksimal 100 karakter.', 400);
        }

        $page = $this->parsePositiveQueryInteger(
            $this->request->getGet('page') ?? '1'
        );
        $perPage = $this->parsePositiveQueryInteger(
            $this->request->getGet('per_page') ?? '20'
        );

        if ($page === null) {
            return $this->fail('page harus berupa bilangan bulat positif.', 400);
        }

        if ($perPage === null || $perPage > 100) {
            return $this->fail('per_page harus berupa bilangan bulat 1 sampai 100.', 400);
        }

        $total = $this->applySearch($query)->countAllResults();
        $data = $this->applySearch($query)
            ->orderBy($this->orderBy, 'ASC')
            ->findAll($perPage, ($page - 1) * $perPage);

        return $this->respond([
            'status'   => 200,
            'message'  => $this->listMessage,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'data'     => $data,
        ]);
    }

    public function show($id = null)
    {
        $id = $this->parseId($id);

        if ($id === null) {
            return $this->fail('id harus berupa bilangan bulat positif.', 400);
        }

        $data = $this->model->find($id);

        if ($data === null) {
            return $this->failNotFound(
                "{$this->resourceLabel} dengan id {$id} tidak ditemukan."
            );
        }

        return $this->respond([
            'status'  => 200,
            'message' => $this->detailMessage,
            'data'    => $data,
        ]);
    }

    public function create()
    {
        $input = $this->getInput();

        if ($input === null) {
            return $this->fail(
                'Body request harus berupa JSON dan tidak boleh kosong.',
                400
            );
        }

        $input = $this->normalizeInput($this->onlyWritableFields($input));
        $errors = $this->validatePayload($input);

        if ($errors !== []) {
            return $this->failValidationErrors($errors);
        }

        try {
            if (! $this->model->insert($input)) {
                return $this->failValidationErrors($this->model->errors());
            }
        } catch (DatabaseException $exception) {
            return $this->fail(
                "{$this->resourceLabel} gagal ditambahkan karena data bertentangan dengan record yang ada.",
                409
            );
        }

        $id = (int) $this->model->getInsertID();

        return $this->respondCreated([
            'status'  => 201,
            'message' => $this->createMessage,
            'data'    => $this->model->find($id),
        ]);
    }

    public function update($id = null)
    {
        $id = $this->parseId($id);

        if ($id === null) {
            return $this->fail('id harus berupa bilangan bulat positif.', 400);
        }

        $existing = $this->model->find($id);

        if ($existing === null) {
            return $this->failNotFound(
                "{$this->resourceLabel} dengan id {$id} tidak ditemukan."
            );
        }

        $input = $this->getInput();

        if ($input === null) {
            return $this->fail(
                'Body request harus berupa JSON dan tidak boleh kosong.',
                400
            );
        }

        $input = $this->normalizeInput($this->onlyWritableFields($input));

        if ($input === []) {
            return $this->fail(
                'Tidak ada field valid yang dikirim untuk diperbarui.',
                400
            );
        }

        $method = strtoupper($this->request->getMethod());
        $validationData = $method === 'PUT'
            ? $input
            : array_merge($existing, $input);
        $errors = $this->validatePayload($validationData, $id);

        if ($errors !== []) {
            return $this->failValidationErrors($errors);
        }

        try {
            if (! $this->model->update($id, $input)) {
                return $this->failValidationErrors($this->model->errors());
            }
        } catch (DatabaseException $exception) {
            return $this->fail(
                "{$this->resourceLabel} gagal diperbarui karena data bertentangan dengan record yang ada.",
                409
            );
        }

        return $this->respond([
            'status'  => 200,
            'message' => $this->updateMessage,
            'data'    => $this->model->find($id),
        ]);
    }

    public function delete($id = null)
    {
        $id = $this->parseId($id);

        if ($id === null) {
            return $this->fail('id harus berupa bilangan bulat positif.', 400);
        }

        if ($this->model->find($id) === null) {
            return $this->failNotFound(
                "{$this->resourceLabel} dengan id {$id} tidak ditemukan."
            );
        }

        try {
            if (! $this->model->delete($id)) {
                return $this->fail("{$this->resourceLabel} gagal dihapus.", 500);
            }
        } catch (DatabaseException $exception) {
            return $this->fail(
                "{$this->resourceLabel} tidak dapat dihapus karena masih digunakan oleh data lain.",
                409
            );
        }

        return $this->respondDeleted([
            'status'  => 200,
            'message' => "{$this->resourceLabel} dengan id {$id} berhasil dihapus.",
        ]);
    }

    protected function validateExtra(array $data, ?int $id): array
    {
        return [];
    }

    private function getInput(): ?array
    {
        if (strlen((string) $this->request->getBody()) > 65536) {
            return null;
        }

        try {
            $input = $this->request->getJSON(true);
        } catch (HTTPException $exception) {
            return null;
        }

        return is_array($input) && $input !== [] ? $input : null;
    }

    private function onlyWritableFields(array $input): array
    {
        return array_intersect_key($input, array_flip($this->writableFields));
    }

    private function normalizeInput(array $input): array
    {
        foreach ($this->stringFields as $field) {
            if (isset($input[$field]) && is_string($input[$field])) {
                $input[$field] = trim($input[$field]);
            }
        }

        return $input;
    }

    private function validatePayload(array $input, ?int $id = null): array
    {
        if (! $this->validateData($input, $this->validationRules, $this->validationMessages)) {
            return $this->validator->getErrors();
        }

        return $this->validateExtra($input, $id);
    }

    private function applySearch(string $query)
    {
        $builder = $this->model;

        if ($query === '' || $this->searchFields === []) {
            return $builder;
        }

        $builder->groupStart();

        foreach ($this->searchFields as $index => $field) {
            if ($index === 0) {
                $builder->like($field, $query);
            } else {
                $builder->orLike($field, $query);
            }
        }

        if ($this->searchNumericId && ctype_digit($query)) {
            $builder->orWhere($this->primaryKey, (int) $query);
        }

        return $builder->groupEnd();
    }

    private function parsePositiveQueryInteger($value): ?int
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT);

        return $parsed !== false && $parsed > 0 ? $parsed : null;
    }

    private function parseId($id): ?int
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            return null;
        }

        return (int) $id;
    }
}
