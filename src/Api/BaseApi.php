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
     *   body?: string,
     *   authenticated?: bool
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

    /**
     * La API envuelve casi todas las respuestas en `{"data": ...}`. El
     * catálogo de barrios es la excepción: devuelve la lista pelada. Este
     * helper acepta las dos formas.
     */
    protected function unwrapData(mixed $payload): mixed
    {
        if (\is_array($payload) && \array_key_exists('data', $payload)) {
            return $payload['data'];
        }

        return $payload;
    }

    /**
     * Igual que `unwrapData()`, pero garantizando una lista.
     *
     * @return array<int, mixed>
     */
    protected function unwrapDataList(mixed $payload): array
    {
        $data = $this->unwrapData($payload);

        if (!\is_array($data)) {
            return [];
        }

        return \array_is_list($data) ? $data : [$data];
    }

    /**
     * Comprueba los campos obligatorios **antes** de gastar un request.
     *
     * Cada entrada de `$required` es un nombre de campo o una lista de
     * alias aceptados (la documentación oficial usa nombres distintos en la
     * tabla de campos y en el ejemplo de algunas operaciones).
     *
     * @param array<string, mixed>           $payload
     * @param list<string|list<string>>      $required
     *
     * @throws \InvalidArgumentException
     */
    protected function requireFields(array $payload, array $required, string $context): void
    {
        $missing = [];

        foreach ($required as $field) {
            $aliases = \is_array($field) ? $field : [$field];

            foreach ($aliases as $alias) {
                if (isset($payload[$alias]) || (\array_key_exists($alias, $payload) && $payload[$alias] !== null)) {
                    continue 2;
                }
            }

            $missing[] = \implode('|', $aliases);
        }

        if ($missing !== []) {
            throw new \InvalidArgumentException(\sprintf(
                '%s: missing required field(s): %s.',
                $context,
                \implode(', ', $missing)
            ));
        }
    }
}
