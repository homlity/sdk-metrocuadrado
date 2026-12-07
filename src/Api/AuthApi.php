<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Api;

use Metrocuadrado\Sdk\Auth\AccessToken;
use Metrocuadrado\Sdk\Auth\Credentials;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Exception\ApiException;
use Metrocuadrado\Sdk\Exception\AuthException;
use Metrocuadrado\Sdk\Exception\CredentialsRejectedException;
use Metrocuadrado\Sdk\Http\HttpClientInterface;

/**
 * Emisión de tokens JWT.
 *
 * `POST {authBaseUrl}/v1/api/core/oauth2/tokens`
 *
 * Es el único endpoint que no exige JWT: le basta la API key. Responde 200 con
 * `{"data": {"id_token", "token_type", "expires_in"}}`. Las credenciales
 * inválidas llegan como 406 o, desde finales de 2026, como 200 con
 * `data.message` y sin `id_token` (`CredentialsRejectedException`).
 */
final class AuthApi extends BaseApi
{
    /**
     * Status con el que la API señala credenciales inválidas en este endpoint.
     */
    private const INVALID_CREDENTIALS_STATUS = 406;

    private readonly string $tokenUrl;

    public function __construct(HttpClientInterface $httpClient, Config|string $tokenUrl)
    {
        parent::__construct($httpClient);

        $this->tokenUrl = $tokenUrl instanceof Config ? $tokenUrl->tokenUrl() : $tokenUrl;
    }

    /**
     * Genera un token nuevo. Cada llamada consume un request contra la API:
     * para reutilizar y renovar el token usa `CredentialsTokenProvider`.
     *
     * @throws AuthException Credenciales inválidas o respuesta sin `id_token`.
     */
    public function token(Credentials $credentials): AccessToken
    {
        // Se toma antes del envío: así la expiración calculada nunca queda
        // por delante de la real.
        $issuedAt = \time();

        try {
            $payload = $this->send('POST', $this->tokenUrl, [
                'json' => $credentials->toArray(),
                // El emisor de tokens no acepta el JWT que aún no existe.
                'authenticated' => false,
            ]);
        } catch (ApiException $exception) {
            if ($exception->statusCode() === self::INVALID_CREDENTIALS_STATUS) {
                throw new AuthException(
                    \sprintf(
                        'Invalid Metrocuadrado credentials for "%s" (status %d).',
                        $credentials->username(),
                        self::INVALID_CREDENTIALS_STATUS
                    ),
                    $exception->response(),
                    $exception
                );
            }

            throw $exception;
        }

        if (!\is_array($payload)) {
            throw new AuthException('Token endpoint returned a non-JSON body.');
        }

        $data = $payload['data'] ?? null;
        if (\is_array($data) && !isset($data['id_token']) && (
            \is_string($data['message'] ?? null)
            || \array_key_exists('incorrectPassword', $data)
            || \array_key_exists('hasActiveMembership', $data)
            || \array_key_exists('accountLocked', $data)
        )) {
            throw CredentialsRejectedException::fromTokenData($credentials->username(), $data);
        }

        try {
            return AccessToken::fromApiPayload($payload, $issuedAt);
        } catch (\InvalidArgumentException $exception) {
            throw new AuthException(
                'Unexpected token response: ' . $exception->getMessage(),
                null,
                $exception
            );
        }
    }

    public function tokenUrl(): string
    {
        return $this->tokenUrl;
    }
}
