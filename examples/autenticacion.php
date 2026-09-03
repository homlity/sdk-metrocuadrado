<?php

/**
 * Autenticación contra la API de Metrocuadrado.
 *
 * Uso:
 *   METROCUADRADO_API_KEY=... \
 *   METROCUADRADO_USERNAME=... \
 *   METROCUADRADO_PASSWORD=... \
 *   METROCUADRADO_IDENTIFICATION=... \
 *   php examples/autenticacion.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Metrocuadrado\Sdk\Auth\Credentials;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Exception\AuthException;
use Metrocuadrado\Sdk\Exception\TransportException;
use Metrocuadrado\Sdk\MetrocuadradoClient;

$credentials = new Credentials(
    username: (string) \getenv('METROCUADRADO_USERNAME'),
    password: (string) \getenv('METROCUADRADO_PASSWORD'),
    identification: (string) \getenv('METROCUADRADO_IDENTIFICATION'),
);

// Config::production(...) para el entorno real.
$config = Config::development(
    apiKey: (string) \getenv('METROCUADRADO_API_KEY'),
    credentials: $credentials,
);

$client = new MetrocuadradoClient($config);

try {
    $token = $client->token();

    \printf("Emisor:     %s\n", $config->tokenUrl());
    \printf("Tipo:       %s\n", $token->tokenType());
    \printf("Vigencia:   %d s (hasta %s)\n", $token->expiresIn(), \date('c', $token->expiresAt()));
    \printf("JWT:        %s…\n", \substr($token->idToken(), 0, 24));

    // La segunda llamada reutiliza el token cacheado: no gasta un request.
    $client->token();

    // A partir de aquí, `$client->httpClient()` inyecta el JWT en el header
    // `token` de cada petición y lo renueva solo si la API responde 401.
} catch (AuthException $exception) {
    \fwrite(\STDERR, 'Credenciales rechazadas: ' . $exception->getMessage() . \PHP_EOL);
    exit(1);
} catch (TransportException $exception) {
    \fwrite(\STDERR, 'Fallo de red: ' . $exception->getMessage() . \PHP_EOL);
    exit(1);
}
