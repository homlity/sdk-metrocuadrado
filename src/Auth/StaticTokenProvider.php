<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Auth;

use Metrocuadrado\Sdk\Exception\AuthException;

/**
 * Proveedor para quien ya tiene un JWT obtenido por fuera del SDK.
 * No puede renovar: `refresh()` falla en cuanto el token caduca.
 */
final class StaticTokenProvider implements TokenProviderInterface
{
    private readonly AccessToken $token;

    public function __construct(AccessToken|string $token)
    {
        $this->token = $token instanceof AccessToken ? $token : new AccessToken($token);
    }

    public function token(): AccessToken
    {
        return $this->token;
    }

    public function refresh(): AccessToken
    {
        throw new AuthException(
            'StaticTokenProvider cannot refresh the token: provide Credentials to renew it automatically.'
        );
    }
}
