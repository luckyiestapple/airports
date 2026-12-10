<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiTokenFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $expectedToken = $this->environmentValue('API_ACCESS_TOKEN');

        if ($expectedToken === '') {
            $expectedToken = $this->environmentValue('API_BEARER_TOKEN');
        }

        if (strlen($expectedToken) < 32) {
            return service('response')
                ->setStatusCode(503)
                ->setJSON([
                    'status'  => 503,
                    'message' => 'API authentication is not configured.',
                ]);
        }

        $authorization = $request->getHeaderLine('Authorization');

        if (
            ! preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches) ||
            ! hash_equals($expectedToken, trim($matches[1]))
        ) {
            return service('response')
                ->setStatusCode(401)
                ->setHeader('WWW-Authenticate', 'Bearer')
                ->setJSON([
                    'status'  => 401,
                    'message' => 'A valid bearer token is required.',
                ]);
        }

        return null;
    }

    private function environmentValue(string $key): string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        return is_string($value) ? $value : '';
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ): void {
    }
}
