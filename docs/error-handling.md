<p align="right"><sub><a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">Portal de desarrolladores</a></sub></p>

# Manejo de errores

Esta parte del SDK ya está implementada: es independiente del dominio.

## Jerarquía

```
RuntimeException
├── MetrocuadradoException        raíz del SDK
│   └── ApiException              respuesta HTTP no 2xx
│       ├── AuthException         401, 403
│       ├── NotFoundException     404
│       ├── ConflictException     409
│       ├── ValidationException   422
│       └── RateLimitException    429
├── TransportException            fallo de red / cURL (no hubo respuesta)
└── WebhookException              notificación de webhook inválida
```

Cualquier otro status no 2xx (400, 500, 503, ...) produce un `ApiException`.

El endpoint de token es la excepción a la tabla: responde `406` cuando las
credenciales son inválidas, y `AuthApi` traduce ese `406` a `AuthException`
(ver [docs/autenticacion.md](autenticacion.md)).

## Diagnóstico

```php
use Metrocuadrado\Sdk\Exception\ApiException;
use Metrocuadrado\Sdk\Exception\TransportException;

try {
    // ... llamada al SDK
} catch (ApiException $e) {
    $e->statusCode();        // int|null
    $e->firstErrorMessage(); // primer mensaje legible del cuerpo JSON
    $e->defaultCode();       // código de error canónico de la API
    $e->trackingId();        // id de correlación para reportar a soporte
    $e->json();              // cuerpo decodificado, o null si no era JSON
    $e->response();          // ApiResponse cruda
} catch (TransportException $e) {
    // No hubo respuesta: timeout, DNS, TLS. Incluye curl_errno y curl_error.
}
```

`firstErrorMessage()` tolera los formatos `{message}`, `{detail}`,
`{errors: ["..."]}` y `{errors: [{message|detail|msg}]}`.

`trackingId()` consulta `x-tracking-id`, `x-request-id` y `x-correlation-id`.

`defaultCode()` consulta `defaultCode`, `code`, `error_code` y `errorCode`.

> **PENDIENTE:** añadir a estas tres listas las claves y headers reales del
> formato de error de Metrocuadrado cuando se disponga de la especificación.

## Seguridad

Los mensajes de excepción **nunca** incluyen credenciales, cookies, tokens ni
headers de `Authorization`. `ApiException` incorpora únicamente método, path,
status y los primeros 500 caracteres del cuerpo de la respuesta;
`TransportException` incorpora únicamente el código y mensaje de cURL.

## Validación local

Los errores de validación previos al envío son `InvalidArgumentException`, no
`ApiException`: se detectan **antes** de gastar un request contra la API.

---

<p align="center"><sub>Parte del SDK <a href="https://packagist.org/packages/homlity/sdk-metrocuadrado"><code>homlity/sdk-metrocuadrado</code></a>, mantenido por <a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">homlity.com/desarrolladores</a></sub></p>
