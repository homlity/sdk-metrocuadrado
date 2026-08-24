<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Fake;

use Metrocuadrado\Sdk\Http\ApiResponse;
use Metrocuadrado\Sdk\Http\HttpClientInterface;

/**
 * Doble de test del cliente HTTP. Devuelve respuestas encoladas y registra
 * cada llamada recibida. Ninguna prueba del SDK toca la red.
 */
final class FakeHttpClient implements HttpClientInterface
{
    /**
     * @var list<ApiResponse|\Throwable>
     */
    private array $queue = [];

    /**
     * @var list<array{method: string, path: string, options: array<string, mixed>}>
     */
    private array $calls = [];

    public function push(ApiResponse|\Throwable $response): self
    {
        $this->queue[] = $response;

        return $this;
    }

    public function pushJson(int $statusCode, mixed $body, array $headers = []): self
    {
        return $this->push(new ApiResponse($statusCode, $headers, (string) \json_encode($body)));
    }

    public function request(string $method, string $path, array $options = []): ApiResponse
    {
        $this->calls[] = ['method' => $method, 'path' => $path, 'options' => $options];

        if ($this->queue === []) {
            throw new \LogicException(\sprintf('FakeHttpClient has no queued response for %s %s.', $method, $path));
        }

        $next = \array_shift($this->queue);

        if ($next instanceof \Throwable) {
            throw $next;
        }

        return $next;
    }

    /**
     * @return list<array{method: string, path: string, options: array<string, mixed>}>
     */
    public function calls(): array
    {
        return $this->calls;
    }

    public function callCount(): int
    {
        return \count($this->calls);
    }
}
