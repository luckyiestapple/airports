<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiKeyFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $expectedKey = $this->environmentValue('API_KEY');

        if (strlen($expectedKey) < 32) {
            return service('response')
                ->setStatusCode(503)
                ->setJSON([
                    'status'  => 503,
                    'message' => 'API key is not configured.',
                ]);
        }

        if (! hash_equals($expectedKey, trim($request->getHeaderLine('X-API-Key')))) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON([
                    'status'   => 401,
                    'error'    => 401,
                    'messages' => ['error' => 'API key tidak valid.'],
                ]);
        }

        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ): void {
    }

    private function environmentValue(string $key): string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        return is_string($value) ? $value : '';
    }
}
