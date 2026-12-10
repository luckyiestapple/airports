<?php

use App\Filters\ApiKeyFilter;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ApiKeyFilterTest extends CIUnitTestCase
{
    private array $previousEnv;

    private array $previousServer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousEnv = [
            'exists' => array_key_exists('API_KEY', $_ENV),
            'value'  => $_ENV['API_KEY'] ?? null,
        ];
        $this->previousServer = [
            'exists' => array_key_exists('API_KEY', $_SERVER),
            'value'  => $_SERVER['API_KEY'] ?? null,
        ];

        unset($_ENV['API_KEY'], $_SERVER['API_KEY']);
        putenv('API_KEY');
    }

    protected function tearDown(): void
    {
        if ($this->previousEnv['exists']) {
            $_ENV['API_KEY'] = $this->previousEnv['value'];
        } else {
            unset($_ENV['API_KEY']);
        }

        if ($this->previousServer['exists']) {
            $_SERVER['API_KEY'] = $this->previousServer['value'];
        } else {
            unset($_SERVER['API_KEY']);
        }

        if (is_string($this->previousEnv['value'])) {
            putenv('API_KEY=' . $this->previousEnv['value']);
        } else {
            putenv('API_KEY');
        }

        parent::tearDown();
    }

    public function testMissingConfiguredKeyFailsClosed(): void
    {
        $response = (new ApiKeyFilter())->before($this->requestWithApiKey(''));

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertSame(503, $response->getStatusCode());
    }

    public function testInvalidKeyIsRejected(): void
    {
        $this->setExpectedKey();

        $response = (new ApiKeyFilter())->before(
            $this->requestWithApiKey('invalid-key')
        );

        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertSame(401, $response->getStatusCode());
    }

    public function testValidKeyPasses(): void
    {
        $key = $this->setExpectedKey();

        $this->assertNull(
            (new ApiKeyFilter())->before($this->requestWithApiKey($key))
        );
    }

    private function setExpectedKey(): string
    {
        $key = str_repeat('b', 64);
        $_ENV['API_KEY'] = $key;
        $_SERVER['API_KEY'] = $key;

        return $key;
    }

    private function requestWithApiKey(string $key): RequestInterface
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getHeaderLine')
            ->with('X-API-Key')
            ->willReturn($key);

        return $request;
    }
}
