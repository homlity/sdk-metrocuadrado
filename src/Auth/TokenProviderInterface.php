<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Auth;

interface TokenProviderInterface
{
    /**
     * Token vigente. Lo obtiene o lo renueva si hace falta.
     */
    public function token(): AccessToken;

    /**
     * Fuerza la obtención de un token nuevo, descartando el cacheado.
     */
    public function refresh(): AccessToken;
}
