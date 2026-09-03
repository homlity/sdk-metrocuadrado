<p align="right"><sub><a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">Portal de desarrolladores</a></sub></p>

# Notificaciones: el `responseUrl`

Metrocuadrado **no expone webhooks con suscripción**: no hay endpoint para
registrar una URL ni catálogo de eventos. Lo que hay es un callback por
operación, declarado en el propio payload.

## Cómo funciona

Las operaciones asíncronas llevan un campo `responseUrl` —obligatorio al
publicar y actualizar inmuebles y al crear y actualizar agentes— y es ahí donde
la API entrega el resultado del procesamiento:

```php
$client->realEstate()->publish([
    // ...
    'responseUrl' => 'https://tu-dominio.com/api/metrocuadrado/callback',
]);
```

Por esa vía llegan también los rechazos: un `neighborhoodId` que no exista en el
catálogo produce un 400 **en el callback**, no en la respuesta HTTP de la
publicación, que ya había devuelto 201.

La otra vía para conocer el estado es consultar la transacción; ver
[docs/task-polling.md](task-polling.md).

## Verificación de autenticidad

La documentación oficial no describe firma, HMAC ni token compartido para estas
notificaciones. Por eso el SDK **no incluye** un verificador: una verificación
de firma inventada es peor que ninguna, porque da una falsa sensación de
autenticidad.

Mientras no haya mecanismo oficial, protege tu endpoint por tu cuenta: URL con
un secreto largo e impredecible por integración, HTTPS, y contrastar siempre el
`transactionId` recibido contra el que devolvió el SDK antes de dar por buena la
notificación.

> **Pendiente de la documentación oficial:** formato exacto del payload que se
> entrega en el `responseUrl`, reintentos, y mecanismo de verificación si lo hay.

---

<p align="center"><sub>Parte del SDK <a href="https://packagist.org/packages/homlity/sdk-metrocuadrado"><code>homlity/sdk-metrocuadrado</code></a>, mantenido por <a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">homlity.com/desarrolladores</a></sub></p>
