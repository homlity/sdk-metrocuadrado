<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Http;

use Metrocuadrado\Sdk\Auth\TokenProviderInterface;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Exception\AuthException;

/**
 * Decorador que añade el JWT a cada request y, ante un 401, lo renueva y
 * reintenta una única vez.
 *
 * Metrocuadrado NO usa `Authorization: Bearer`: el JWT viaja en el header
 * `token` (ver `Config::TOKEN_HEADER`).
 *
 * Pasar `'authenticated' => false` en las opciones omite el JWT; así llama el
 * SDK al propio emisor de tokens y a los endpoints que sólo exigen API key.
 */
final class AuthenticatedHttpClient implements HttpClientInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly TokenProviderInterface $tokenProvider,
        private readonly string $tokenHeaderName = Config::TOKEN_HEADER
    ) {
    }

    public function request(string $method, string $path, array $options = []): ApiResponse
    {
        $authenticated = $options['authenticated'] ?? true;
        unset($options['authenticated']);

        // Un header `token` explícito manda sobre el proveedor.
        if ($authenticated === false || $this->hasExplicitToken($options)) {
            return $this->httpClient->request($method, $path, $options);
        }

        $response = $this->httpClient->request(
            $method,
            $path,
            $this->withToken($options, $this->tokenProvider->token()->idToken())
        );

        if ($response->statusCode() !== 401) {
            return $response;
        }

        // El token pudo caducar en vuelo o haber sido revocado: se renueva y
        // se reintenta exactamente una vez.
        try {
            $refreshed = $this->tokenProvider->refresh()->idToken();
        } catch (AuthException) {
            // El proveedor no sabe renovar: devuelve el 401 original para que
            // `BaseApi` lo convierta en la excepción que corresponda.
            return $response;
        }

        return $this->httpClient->request($method, $path, $this->withToken($options, $refreshed));
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function withToken(array $options, string $token): array
    {
        $headers = $options['headers'] ?? [];
        $headers[$this->tokenHeaderName] = $token;
        $options['headers'] = $headers;

        return $options;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function hasExplicitToken(array $options): bool
    {
        foreach (\array_keys($options['headers'] ?? []) as $name) {
            if (\strcasecmp((string) $name, $this->tokenHeaderName) === 0) {
                return true;
            }
        }

        return false;
    }
}
