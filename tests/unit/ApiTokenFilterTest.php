<?php

use App\Filters\ApiTokenFilter;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ApiTokenFilterTest extends CIUnitTestCase
{
    private array $previousEnv;

    private array $previousServer;

    private array $previousBearerAlias;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousEnv = [
            'exists' => array_key_exists('API_ACCESS_TOKEN', $_ENV),
            'value'  => $_ENV['API_ACCESS_TOKEN'] ?? null,
        ];
        $this->previousServer = [
            'exists' => array_key_exists('API_ACCESS_TOKEN', $_SERVER),
            'value'  => $_SERVER['API_ACCESS_TOKEN'] ?? null,
        ];
        $this->previousBearerAlias = [
            'envExists'    => array_key_exists('API_BEARER_TOKEN', $_ENV),
            'envValue'     => $_ENV['API_BEARER_TOKEN'] ?? null,
            'serverExists' => array_key_exists('API_BEARER_TOKEN', $_SERVER),
            'serverValue'  => $_SERVER['API_BEARER_TOKEN'] ?? null,
        ];

        unset(
            $_ENV['API_ACCESS_TOKEN'],
            $_SERVER['API_ACCESS_TOKEN'],
            $_ENV['API_BEARER_TOKEN'],
            $_SERVER['API_BEARER_TOKEN']
        );
        putenv('API_ACCESS_TOKEN');
        putenv('API_BEARER_TOKEN');
    }

    protected function tearDown(): void
    {
        if ($this->previousEnv['exists']) {
            $_ENV['API_ACCESS_TOKEN'] = $this->previousEnv['value'];
        } else {
            unset($_ENV['API_ACCESS_TOKEN']);
        }

        if ($this->previousServer['exists']) {
            $_SERVER['API_ACCESS_TOKEN'] = $this->previousServer['value'];
        } else {
            unset($_SERVER['API_ACCESS_TOKEN']);
        }

        if (is_string($this->previousEnv['value'])) {
            putenv('API_ACCESS_TOKEN=' . $this->previousEnv['value']);
        } else {
            putenv('API_ACCESS_TOKEN');
        }

        if ($this->previousBearerAlias['envExists']) {
            $_ENV['API_BEARER_TOKEN'] = $this->previousBearerAlias['envValue'];
        } else {
            unset($_ENV['API_BEARER_TOKEN']);
        }

        if ($this->previousBearerAlias['serverExists']) {
            $_SERVER['API_BEARER_TOKEN'] = $this->previousBearerAlias['serverValue'];
        } else {
            unset($_SERVER['API_BEARER_TOKEN']);
        }

        if (is_string($this->previousBearerAlias['envValue'])) {
            putenv('API_BEARER_TOKEN=' . $this->previousBearerAlias['envValue']);
        } else {
            putenv('API_BEARER_TOKEN');
        }

        parent::tearDown();
    }

    public function testMissingConfiguredTokenFailsClosed(): void
    {
        $response = (new ApiTokenFilter())->before($this->requestWithAuthorization(''));

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertSame(503, $response->getStatusCode());
    }

    public function testInvalidBearerTokenIsRejected(): void
    {
        $this->setExpectedToken();

        $response = (new ApiTokenFilter())->before(
            $this->requestWithAuthorization('Bearer invalid-token')
        );

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertSame(401, $response->getStatusCode());
    }

    public function testValidBearerTokenPasses(): void
    {
        $token = $this->setExpectedToken();
        $filter = new ApiTokenFilter();

        $this->assertNull(
            $filter->before($this->requestWithAuthorization('Bearer ' . $token))
        );
    }

    public function testLegacyBearerTokenEnvironmentAliasPasses(): void
    {
        $token = str_repeat('c', 64);
        $_ENV['API_BEARER_TOKEN'] = $token;

        $this->assertNull(
            (new ApiTokenFilter())->before($this->requestWithAuthorization('Bearer ' . $token))
        );
    }

    private function setExpectedToken(): string
    {
        $token = str_repeat('a', 64);
        $_ENV['API_ACCESS_TOKEN'] = $token;
        $_SERVER['API_ACCESS_TOKEN'] = $token;

        return $token;
    }

    private function requestWithAuthorization(string $header): RequestInterface
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getHeaderLine')
            ->with('Authorization')
            ->willReturn($header);

        return $request;
    }
}
