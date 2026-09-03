<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Auth;

/**
 * Token JWT devuelto por `POST /v1/api/core/oauth2/tokens`.
 *
 * La API responde `{"data": {"id_token": "...", "token_type": "Bearer",
 * "expires_in": 3600}}`. El token vive una hora.
 */
final class AccessToken
{
    /**
     * Vida por defecto cuando la respuesta no trae `expires_in`: 1 hora,
     * el valor documentado.
     */
    public const DEFAULT_EXPIRES_IN = 3600;

    private readonly int $issuedAt;

    public function __construct(
        private readonly string $idToken,
        private readonly string $tokenType = 'Bearer',
        private readonly int $expiresIn = self::DEFAULT_EXPIRES_IN,
        ?int $issuedAt = null
    ) {
        if (\trim($this->idToken) === '') {
            throw new \InvalidArgumentException('Access token is empty.');
        }

        $this->issuedAt = $issuedAt ?? \time();
    }

    /**
     * Construye el token desde el cuerpo de la respuesta. Acepta tanto el
     * sobre completo `{"data": {...}}` como el objeto interior.
     *
     * @param array<string, mixed> $payload
     */
    public static function fromApiPayload(array $payload, ?int $issuedAt = null): self
    {
        $data = $payload['data'] ?? $payload;

        if (!\is_array($data)) {
            throw new \InvalidArgumentException('Token response has no "data" object.');
        }

        $idToken = $data['id_token'] ?? null;
        if (!\is_string($idToken) || $idToken === '') {
            throw new \InvalidArgumentException('Token response has no "id_token".');
        }

        $tokenType = $data['token_type'] ?? 'Bearer';
        $expiresIn = $data['expires_in'] ?? self::DEFAULT_EXPIRES_IN;

        return new self(
            $idToken,
            \is_string($tokenType) && $tokenType !== '' ? $tokenType : 'Bearer',
            \is_numeric($expiresIn) ? (int) $expiresIn : self::DEFAULT_EXPIRES_IN,
            $issuedAt
        );
    }

    public function idToken(): string
    {
        return $this->idToken;
    }

    public function tokenType(): string
    {
        return $this->tokenType;
    }

    public function expiresIn(): int
    {
        return $this->expiresIn;
    }

    public function issuedAt(): int
    {
        return $this->issuedAt;
    }

    public function expiresAt(): int
    {
        return $this->issuedAt + $this->expiresIn;
    }

    /**
     * @param int $leewaySeconds Margen para considerarlo expirado antes de
     *                           tiempo y evitar carreras contra el reloj del
     *                           servidor.
     */
    public function isExpired(int $leewaySeconds = 60, ?int $now = null): bool
    {
        return ($now ?? \time()) + $leewaySeconds >= $this->expiresAt();
    }

    public function __toString(): string
    {
        return $this->idToken;
    }

    /**
     * El JWT nunca se vuelca completo en depuración.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'idToken' => \substr($this->idToken, 0, 8) . '…',
            'tokenType' => $this->tokenType,
            'expiresIn' => $this->expiresIn,
            'expiresAt' => $this->expiresAt(),
        ];
    }
}
