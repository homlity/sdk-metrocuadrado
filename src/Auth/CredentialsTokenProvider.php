<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Auth;

use Metrocuadrado\Sdk\Api\AuthApi;

/**
 * Obtiene el JWT con las credenciales de la inmobiliaria y lo reutiliza
 * durante su hora de vida, renovándolo sólo cuando está por caducar.
 *
 * La caché es de proceso: no persiste entre peticiones PHP. Para compartirla
 * (APCu, Redis, base de datos) implementa `TokenProviderInterface` envolviendo
 * a este proveedor.
 */
final class CredentialsTokenProvider implements TokenProviderInterface
{
    /**
     * Margen por defecto: se renueva un minuto antes de la expiración real.
     */
    public const DEFAULT_LEEWAY_SECONDS = 60;

    private ?AccessToken $token = null;

    public function __construct(
        private readonly AuthApi $authApi,
        private readonly Credentials $credentials,
        private readonly int $leewaySeconds = self::DEFAULT_LEEWAY_SECONDS
    ) {
        if ($this->leewaySeconds < 0) {
            throw new \InvalidArgumentException('Leeway cannot be negative.');
        }
    }

    public function token(): AccessToken
    {
        if ($this->token === null || $this->token->isExpired($this->leewaySeconds)) {
            return $this->refresh();
        }

        return $this->token;
    }

    public function refresh(): AccessToken
    {
        return $this->token = $this->authApi->token($this->credentials);
    }

    /**
     * Descarta el token cacheado sin pedir uno nuevo.
     */
    public function forget(): void
    {
        $this->token = null;
    }

    /**
     * Token cacheado, sin disparar ninguna llamada. `null` si no hay.
     */
    public function cachedToken(): ?AccessToken
    {
        return $this->token;
    }
}
