<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Exception;

/**
 * El emisor de tokens rechazó las credenciales respondiendo `200`.
 *
 * Desde finales de 2026 la API ya no usa `406` para esto: devuelve
 * `{"responseCode": 1000, "data": {"message": "...", "accountLocked": bool,
 * "incorrectPassword": bool, "hasActiveMembership": bool}}` sin `id_token`.
 */
final class CredentialsRejectedException extends AuthException
{
    public function __construct(
        string $message,
        private readonly string $reason,
        private readonly ?bool $accountLocked = null,
        private readonly ?bool $incorrectPassword = null,
        private readonly ?bool $hasActiveMembership = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, null, $previous);
    }

    /**
     * @param array<string, mixed> $data El objeto `data` de la respuesta.
     */
    public static function fromTokenData(string $username, array $data): self
    {
        $reason = \is_string($data['message'] ?? null) ? \trim($data['message']) : '';
        $flag = static fn (string $key): ?bool => \is_bool($data[$key] ?? null) ? $data[$key] : null;

        return new self(
            \sprintf(
                'Metrocuadrado rejected the credentials for "%s"%s',
                $username,
                $reason !== '' ? ': ' . $reason : '.'
            ),
            $reason,
            $flag('accountLocked'),
            $flag('incorrectPassword'),
            $flag('hasActiveMembership'),
        );
    }

    /** Texto que devolvió la API, tal cual. */
    public function reason(): string
    {
        return $this->reason;
    }

    public function accountLocked(): ?bool
    {
        return $this->accountLocked;
    }

    public function incorrectPassword(): ?bool
    {
        return $this->incorrectPassword;
    }

    public function hasActiveMembership(): ?bool
    {
        return $this->hasActiveMembership;
    }
}
