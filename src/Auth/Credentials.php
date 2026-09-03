<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Auth;

/**
 * Credenciales de la inmobiliaria exigidas por el endpoint de token.
 *
 * Documentación oficial: POST `/v1/api/core/oauth2/tokens`, cuerpo JSON con
 * `username`, `password` e `identification`.
 */
final class Credentials
{
    /**
     * @param string $username       Email de la inmobiliaria.
     * @param string $password       Contraseña de la inmobiliaria.
     * @param string $identification Número de identificación (NIT/documento).
     */
    public function __construct(
        private readonly string $username,
        private readonly string $password,
        private readonly string $identification
    ) {
        if (\trim($this->username) === '') {
            throw new \InvalidArgumentException('Username is required.');
        }

        if ($this->password === '') {
            throw new \InvalidArgumentException('Password is required.');
        }

        if (\trim($this->identification) === '') {
            throw new \InvalidArgumentException('Identification is required.');
        }
    }

    public function username(): string
    {
        return $this->username;
    }

    public function identification(): string
    {
        return $this->identification;
    }

    /**
     * Cuerpo JSON tal como lo espera el endpoint de token.
     *
     * @return array{username: string, password: string, identification: string}
     */
    public function toArray(): array
    {
        return [
            'username' => $this->username,
            'password' => $this->password,
            'identification' => $this->identification,
        ];
    }

    /**
     * La contraseña nunca se expone en volcados de depuración ni en logs.
     *
     * @return array{username: string, password: string, identification: string}
     */
    public function __debugInfo(): array
    {
        return [
            'username' => $this->username,
            'password' => '***',
            'identification' => $this->identification,
        ];
    }
}
