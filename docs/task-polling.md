<p align="right"><sub><a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">Portal de desarrolladores</a></sub></p>

# Operaciones asíncronas y seguimiento

Cinco operaciones de la API no se resuelven en el acto:

| Operación | Método del SDK |
| --- | --- |
| Publicar inmueble | `realEstate()->publish()` |
| Actualizar inmueble | `realEstate()->update()` |
| Despublicar inmueble | `realEstate()->unpublish()` |
| Crear agente | `agents()->create()` |
| Actualizar agente | `agents()->update()` |

Todas devuelven un `Data\TransactionReceipt`:

```php
$receipt = $client->realEstate()->publish($property);

$receipt->transactionId();   // "2a0f2cd3-e6ad-4980-8f2a-bbc9047c8629" o null
$receipt->message();         // "Transacción de publicación recibida"
$receipt->isAsynchronous();  // true si la API devolvió un transactionId
$receipt->raw();             // cuerpo `data` completo
```

`isAsynchronous()` es `false` cuando la API resuelve en el acto: la
despublicación, por ejemplo, responde `{"id": 12345, "status": "unpublished"}`.

## Las dos vías de resultado

**1. Callback (la principal).** El `responseUrl` del payload es obligatorio en
publicación, actualización y creación de agentes: ahí es donde Metrocuadrado
notifica el resultado, incluidos los rechazos —un `neighborhoodId` inexistente
llega como 400 por esta vía, no en la respuesta HTTP de la publicación.

**2. Consulta.** Con el `transactionId`:

```php
$transaction = $client->transactions()->find($receipt->transactionId());
```

## Polling

El SDK no trae un bucle de polling porque la documentación no publica los
estados posibles de una transacción ni un tiempo de resolución esperado. Con esa
información se puede escribir uno en cuatro líneas sobre `transactions()->find()`,
pero la vía recomendada por Metrocuadrado es el `responseUrl`.

> **Pendiente de la documentación oficial:** valores del campo `status` de una
> transacción y forma del payload que se entrega en el `responseUrl`.

---

<p align="center"><sub>Parte del SDK <a href="https://packagist.org/packages/homlity/sdk-metrocuadrado"><code>homlity/sdk-metrocuadrado</code></a>, mantenido por <a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">homlity.com/desarrolladores</a></sub></p>
