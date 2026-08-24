<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Api;

use Metrocuadrado\Sdk\Exception\ApiException;
use Metrocuadrado\Sdk\Http\HttpClientInterface;

abstract class BaseApi
{
    public function __construct(protected readonly HttpClientInterface $httpClient)
    {
    }

    /**
     * Envía la petición y convierte cualquier respuesta no 2xx en la
     * subclase de `ApiException` que corresponda al status.
     *
     * @param array{
     *   query?: array<string, scalar|array<scalar>|null>,
     *   headers?: array<string, string>,
     *   json?: mixed,
     *   body?: string
     * } $options
     */
    protected function send(string $method, string $path, array $options = []): mixed
    {
        $response = $this->httpClient->request($method, $path, $options);

        if (!$response->isSuccessful()) {
            throw ApiException::fromResponse(\strtoupper($method), $path, $response);
        }

        return $response->json() ?? $response->body();
    }

    /**
     * Escapa un segmento de path interpolado.
     */
    protected function encodePath(string $value): string
    {
        return \rawurlencode($value);
    }

    /**
     * Acepta un objeto suelto o una lista y siempre devuelve una lista.
     *
     * @param array<int|string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeBatchPayload(array $payload): array
    {
        if ($payload === []) {
            return [];
        }

        if (\array_is_list($payload)) {
            /** @var array<int, array<string, mixed>> $payload */
            return $payload;
        }

        /** @var array<string, mixed> $payload */
        return [$payload];
    }
}
