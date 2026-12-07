<p align="right"><sub><a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">Portal de desarrolladores</a></sub></p>

# Autenticación

Fuente: [documentación oficial, sección Autenticación → Token](https://d9vdogf3mtx42.cloudfront.net/docs/autenticacion/token).

## El contrato

```
POST {authBaseUrl}/v1/api/core/oauth2/tokens
Content-Type: application/json
x-api-key: <API key>

{"username": "...", "password": "...", "identification": "..."}
```

Respuesta `200`:

```json
{"data": {"id_token": "eyJhbGciOi...", "token_type": "Bearer", "expires_in": 3600}}
```

Respuesta `406`: credenciales inválidas.

Es el único endpoint que **no** exige JWT: le basta la API key.

## Dos hosts, dos URLs base

| | Producción | Desarrollo |
| --- | --- | --- |
| Emisor de tokens (`authBaseUrl`) | `https://third-party-apis.metrocuadrado.com` | `https://ptec-core-dev-third-party-apis.metrocuadrado.com` |
| Recursos (`baseUrl`) | `https://www.metrocuadrado.com` | `https://ptec-core-dev.metrocuadrado.com` |

`Config` los mantiene separados. Si se construye con una `baseUrl` propia (mock,
proxy) el emisor por defecto es el de producción; para apuntarlo a otro sitio se
pasa `authBaseUrl` explícitamente.

## Los headers, tal como los espera la API

- `x-api-key`: la API key, en **todas** las peticiones.
- `token`: el JWT, en los endpoints protegidos.

La API **no** usa `Authorization: Bearer`, aunque `token_type` diga `Bearer`.
Las constantes están en `Config::API_KEY_HEADER` y `Config::TOKEN_HEADER`.

## Uso

```php
use Metrocuadrado\Sdk\Auth\Credentials;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\MetrocuadradoClient;

$config = Config::production(
    apiKey: getenv('METROCUADRADO_API_KEY'),
    credentials: new Credentials(
        username: getenv('METROCUADRADO_USERNAME'),
        password: getenv('METROCUADRADO_PASSWORD'),
        identification: getenv('METROCUADRADO_IDENTIFICATION'),
    ),
);

$client = new MetrocuadradoClient($config);

$token = $client->token();   // pide el JWT la primera vez
$token->idToken();           // string
$token->expiresAt();         // timestamp Unix
$token->isExpired();         // bool, con 60 s de margen

$client->token();            // reutiliza el cacheado: no gasta request
```

`Config::development(...)` hace lo mismo contra el entorno de desarrollo.

Ejemplo ejecutable: [`examples/autenticacion.php`](../examples/autenticacion.php).

## Renovación automática

El token vive una hora. `CredentialsTokenProvider` lo cachea y lo renueva
cuando le quedan menos de 60 segundos (margen configurable en el tercer
parámetro del constructor).

Además, `AuthenticatedHttpClient` —el transporte que devuelve
`$client->httpClient()` cuando hay credenciales— inyecta el header `token` en
cada petición y, si la API responde `401`, renueva el JWT y **reintenta una
sola vez**. Nunca reintenta dos.

Para saltarse el JWT en una petición concreta se pasa `'authenticated' => false`
en las opciones; así llama el SDK al propio emisor de tokens y así se llaman los
endpoints que sólo exigen API key (los catálogos, por ejemplo).

## Caché entre peticiones PHP

`CredentialsTokenProvider` cachea **en memoria de proceso**: en una aplicación
web pide un token por petición HTTP. Para compartirlo (APCu, Redis, base de
datos) se implementa `TokenProviderInterface` y se inyecta:

```php
$client = new MetrocuadradoClient($config, tokenProvider: $miProveedorConRedis);
```

Si ya se dispone de un JWT obtenido por fuera, `StaticTokenProvider` lo envuelve;
eso sí, no sabe renovarlo y `refresh()` lanza `AuthException`.

## Errores

| Situación | Excepción |
| --- | --- |
| `406` credenciales inválidas | `AuthException` (el mensaje cita el `username`, nunca la contraseña) |
| `200` con `data.message` y sin `id_token` (credenciales o membresía rechazadas) | `CredentialsRejectedException` (subclase de `AuthException`): `reason()`, `incorrectPassword()`, `hasActiveMembership()`, `accountLocked()` |
| `401` en un endpoint protegido | `AuthException`, tras haber reintentado con token nuevo |
| Cualquier otra respuesta `200` sin `id_token` | `AuthException` |
| Credenciales incompletas | `InvalidArgumentException`, antes de gastar un request |
| Fallo de red | `TransportException` |

Ni la contraseña ni el JWT completo aparecen en mensajes de excepción ni en
`var_dump()`: `Credentials` y `AccessToken` implementan `__debugInfo()`.

---

<p align="center"><sub>Parte del SDK <a href="https://packagist.org/packages/homlity/sdk-metrocuadrado"><code>homlity/sdk-metrocuadrado</code></a>, mantenido por <a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">homlity.com/desarrolladores</a></sub></p>
