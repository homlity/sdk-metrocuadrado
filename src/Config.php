<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk;

/**
 * Credenciales, URL base y timeout de la integración.
 *
 * PENDIENTE (falta spec): Metrocuadrado no publica documentación abierta de su
 * API de integradores, por lo que este SDK NO adivina la URL base ni el nombre
 * del header de autenticación: ambos se reciben por constructor.
 *
 * Cuando se disponga de la especificación oficial se añadirán aquí las
 * constantes `BASE_URL_PRODUCTION`, `BASE_URL_QA` y `BASE_URL_MOCK`, y los
 * parámetros `$baseUrl` y `$authHeaderName` pasarán a tener valores por
 * defecto sin romper compatibilidad (conservan su posición actual).
 */
final class Config
{
    /**
     * @param string $apiKey         Credencial entregada por Metrocuadrado.
     * @param string $baseUrl        URL base del entorno (producción o QA).
     * @param string $authHeaderName Nombre EXACTO del header de autenticación, tal
     *                               como lo indique la documentación oficial.
     * @param int    $timeoutSeconds Timeout de conexión y de lectura, en segundos.
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly string $authHeaderName,
        private readonly int $timeoutSeconds = 30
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
    }

    public function apiKey(): string
    {
        return $this->apiKey;
    }

    public function baseUrl(): string
    {
        return \rtrim($this->baseUrl, '/');
    }

    public function timeoutSeconds(): int
    {
        return $this->timeoutSeconds;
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
}
