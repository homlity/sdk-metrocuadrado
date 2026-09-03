<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk;

use Metrocuadrado\Sdk\Auth\Credentials;

/**
 * Credenciales, URLs base y timeout de la integración.
 *
 * La API de Metrocuadrado vive en dos hosts distintos:
 *
 * - El emisor de tokens (`third-party-apis.metrocuadrado.com`), que expone
 *   `POST /v1/api/core/oauth2/tokens` y sólo exige la API key.
 * - El resto de recursos (`www.metrocuadrado.com/rest-api/...`), que exigen la
 *   API key y, en los endpoints protegidos, el JWT en el header `token`.
 *
 * Por eso hay dos URLs base: `baseUrl()` para los recursos y `authBaseUrl()`
 * para el emisor de tokens. Ambas pueden sobreescribirse por constructor.
 */
final class Config
{
    /** Host de recursos (catálogos, agentes, sucursales, inmuebles, transacciones). */
    public const BASE_URL_PRODUCTION = 'https://www.metrocuadrado.com';
    public const BASE_URL_DEVELOPMENT = 'https://ptec-core-dev.metrocuadrado.com';

    /** Host del emisor de tokens OAuth2. */
    public const AUTH_BASE_URL_PRODUCTION = 'https://third-party-apis.metrocuadrado.com';
    public const AUTH_BASE_URL_DEVELOPMENT = 'https://ptec-core-dev-third-party-apis.metrocuadrado.com';

    /** Path del endpoint de token, relativo a `authBaseUrl()`. */
    public const TOKEN_PATH = '/v1/api/core/oauth2/tokens';

    /** Prefijo de los endpoints de recurso (agentes, sucursales, inmuebles, transacciones). */
    public const REST_API_PREFIX = '/rest-api';

    /**
     * Prefijo de los catálogos.
     *
     * La documentación oficial se contradice: la tabla «Ambientes
     * Disponibles» de regiones, ciudades y características lista
     * `/rest-api/rest-catalogue/...`, mientras que los ejemplos `curl` y las
     * tablas de zonas, sectores y tipos omiten el `/rest-api`. Se toma como
     * defecto el prefijo largo, coherente con el resto de la API, y se deja
     * sobreescribible por constructor.
     */
    public const CATALOGUE_PREFIX = '/rest-api/rest-catalogue';

    /** Header de la API key, exigido por todos los endpoints. */
    public const API_KEY_HEADER = 'x-api-key';

    /** Header del JWT en los endpoints protegidos (no es `Authorization`). */
    public const TOKEN_HEADER = 'token';

    private readonly string $authBaseUrl;

    private readonly string $cataloguePrefix;

    /**
     * @param string           $apiKey         Credencial entregada por Metrocuadrado.
     * @param string           $baseUrl        URL base del host de recursos.
     * @param string           $authHeaderName Nombre del header de la API key.
     * @param int              $timeoutSeconds Timeout de conexión y de lectura, en segundos.
     * @param Credentials|null $credentials    Credenciales de la inmobiliaria; sin ellas el
     *                                         SDK sólo puede llamar endpoints que no exigen JWT.
     * @param string|null      $authBaseUrl    URL base del emisor de tokens. Por defecto se
     *                                         deriva de `$baseUrl` (dev con dev, producción
     *                                         con producción).
     * @param string|null      $cataloguePrefix Prefijo de los catálogos; ver `CATALOGUE_PREFIX`.
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl = self::BASE_URL_PRODUCTION,
        private readonly string $authHeaderName = self::API_KEY_HEADER,
        private readonly int $timeoutSeconds = 30,
        private readonly ?Credentials $credentials = null,
        ?string $authBaseUrl = null,
        ?string $cataloguePrefix = null
    ) {
        if ($this->apiKey === '') {
            throw new \InvalidArgumentException('API key is required.');
        }

        if (\trim($this->baseUrl) === '') {
            throw new \InvalidArgumentException('Base URL is required.');
        }

        if (\trim($this->authHeaderName) === '') {
            throw new \InvalidArgumentException('Auth header name is required.');
        }

        if ($this->timeoutSeconds <= 0) {
            throw new \InvalidArgumentException('Timeout must be greater than zero.');
        }

        if ($authBaseUrl !== null && \trim($authBaseUrl) === '') {
            throw new \InvalidArgumentException('Auth base URL cannot be blank.');
        }

        if ($cataloguePrefix !== null && \trim($cataloguePrefix) === '') {
            throw new \InvalidArgumentException('Catalogue prefix cannot be blank.');
        }

        $this->authBaseUrl = \rtrim($authBaseUrl ?? self::defaultAuthBaseUrl($this->baseUrl), '/');
        $this->cataloguePrefix = '/' . \trim($cataloguePrefix ?? self::CATALOGUE_PREFIX, '/');
    }

    /**
     * Configuración contra el entorno de producción.
     */
    public static function production(string $apiKey, ?Credentials $credentials = null, int $timeoutSeconds = 30): self
    {
        return new self(
            apiKey: $apiKey,
            baseUrl: self::BASE_URL_PRODUCTION,
            timeoutSeconds: $timeoutSeconds,
            credentials: $credentials
        );
    }

    /**
     * Configuración contra el entorno de desarrollo de Metrocuadrado.
     */
    public static function development(string $apiKey, ?Credentials $credentials = null, int $timeoutSeconds = 30): self
    {
        return new self(
            apiKey: $apiKey,
            baseUrl: self::BASE_URL_DEVELOPMENT,
            timeoutSeconds: $timeoutSeconds,
            credentials: $credentials
        );
    }

    public function apiKey(): string
    {
        return $this->apiKey;
    }

    public function baseUrl(): string
    {
        return \rtrim($this->baseUrl, '/');
    }

    public function authBaseUrl(): string
    {
        return $this->authBaseUrl;
    }

    /**
     * URL absoluta del endpoint de token.
     */
    public function tokenUrl(): string
    {
        return $this->authBaseUrl() . self::TOKEN_PATH;
    }

    /**
     * Prefijo de los endpoints de catálogo, sin barra final.
     */
    public function cataloguePrefix(): string
    {
        return $this->cataloguePrefix;
    }

    public function timeoutSeconds(): int
    {
        return $this->timeoutSeconds;
    }

    public function credentials(): ?Credentials
    {
        return $this->credentials;
    }

    public function hasCredentials(): bool
    {
        return $this->credentials !== null;
    }

    /**
     * Headers de autenticación que el cliente HTTP inyecta en cada request.
     *
     * @return array<string, string>
     */
    public function authHeaders(): array
    {
        return [$this->authHeaderName => $this->apiKey];
    }

    /**
     * El emisor de tokens de desarrollo sólo acompaña al host de recursos de
     * desarrollo; cualquier otra URL base se asume de producción.
     */
    private static function defaultAuthBaseUrl(string $baseUrl): string
    {
        return \rtrim(\trim($baseUrl), '/') === self::BASE_URL_DEVELOPMENT
            ? self::AUTH_BASE_URL_DEVELOPMENT
            : self::AUTH_BASE_URL_PRODUCTION;
    }
}
