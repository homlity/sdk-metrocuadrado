<p align="right"><sub><a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">Portal de desarrolladores</a></sub></p>

# Referencia de API — Metrocuadrado

Fuente: <https://d9vdogf3mtx42.cloudfront.net/docs>

## Entornos

| | Producción | Desarrollo |
| --- | --- | --- |
| Emisor de tokens | `https://third-party-apis.metrocuadrado.com` | `https://ptec-core-dev-third-party-apis.metrocuadrado.com` |
| Recursos | `https://www.metrocuadrado.com` | `https://ptec-core-dev.metrocuadrado.com` |

Headers: `x-api-key` en todas las peticiones; `token` (el JWT) en las
protegidas. Ver [docs/autenticacion.md](autenticacion.md).

## Endpoints ↔ métodos del SDK

| Método HTTP | Path | JWT | Método del SDK |
| --- | --- | :---: | --- |
| POST | `/v1/api/core/oauth2/tokens` | — | `auth()->token()` · `token()` |
| GET | `/rest-api/rest-catalogue/regions/` | — | `catalogue()->regions()` |
| GET | `/rest-api/rest-catalogue/cities/?regionId=` | — | `catalogue()->cities($regionId)` |
| GET | `/rest-api/rest-catalogue/zones/?cityId=` | — | `catalogue()->zones($cityId)` |
| GET | `/rest-api/rest-catalogue/sectors/?zoneId=` | — | `catalogue()->sectors($zoneId)` |
| GET | `/rest-api/rest-catalogue/neighborhoods/?cityId=` | — | `catalogue()->neighborhoodsByCity($cityId)` |
| GET | `/rest-api/rest-catalogue/neighborhoods/?sectorId=` | — | `catalogue()->neighborhoodsBySector($sectorId)` |
| GET | `/rest-api/rest-catalogue/neighborhoods/{id}` | — | `catalogue()->neighborhood($id)` |
| GET | `/rest-api/rest-catalogue/neighborhoods/search?q=&cityId=` | — | `catalogue()->searchNeighborhoods($q, $cityId)` |
| GET | `/rest-api/rest-catalogue/businesstypes/` | — | `catalogue()->businessTypes()` |
| GET | `/rest-api/rest-catalogue/realestatetypes/` | — | `catalogue()->realEstateTypes()` |
| GET | `/rest-api/rest-catalogue/amenities/?realEstateType=` | — | `catalogue()->amenities($typeId)` |
| GET | `/rest-api/agents/` | ✅ | `agents()->all()` |
| POST | `/rest-api/agents/` | ✅ | `agents()->create($agent)` |
| PUT | `/rest-api/agents/{agentId}` | ✅ | `agents()->update($agentId, $agent)` |
| GET | `/rest-api/offices/` | ✅ | `offices()->all()` |
| GET | `/rest-api/realestate?status=P\|U` | ✅ | `realEstate()->published()` · `unpublished()` · `listByStatus()` |
| GET | `/rest-api/realestate/{propertyId}` | ✅ | `realEstate()->find($id)` |
| POST | `/rest-api/realestate/publish` | ✅ | `realEstate()->publish($property)` |
| PUT | `/rest-api/realestate/update` | ✅ | `realEstate()->update($property)` |
| PATCH | `/rest-api/realestate/unpublish` | ✅ | `realEstate()->unpublish($id, $responseUrl)` |
| GET | `/rest-api/transactions/{transactionId}` | ✅ | `transactions()->find($id)` |

## Formato de respuesta

Casi todo viene envuelto en `data`; el SDK lo desenvuelve:

```json
{"data": [{"id": 1, "name": "Amazonas"}]}
```

**Excepción:** el catálogo de barrios responde la lista pelada, sin `data`.
`BaseApi::unwrapData()` acepta las dos formas.

## Operaciones asíncronas

Publicar, actualizar y despublicar inmuebles, y crear y actualizar agentes, no
se resuelven en el acto: devuelven un acuse de recibo

```json
{"data": {"transactionId": "2a0f2cd3-…", "response": "Transacción de publicación recibida"}}
```

que el SDK envuelve en `Data\TransactionReceipt`. El resultado definitivo llega
al `responseUrl` del payload (obligatorio en publicación y actualización), y el
estado puede consultarse con `transactions()->find($transactionId)`.

Un `neighborhoodId` que no exista en el catálogo hace que la transacción se
rechace **de forma asíncrona**, notificando un 400 en el `responseUrl`.

## Validación local

El SDK comprueba los campos obligatorios antes de gastar un request y lanza
`InvalidArgumentException`:

- **Publicar / actualizar inmueble:** `realEstateType`, `realEstateOffer`,
  `price`, `city`, `images`, `neighborhood`, `reference1`, `responseUrl`,
  `amenities`.
- **Crear agente:** `email`, `name`, `lastname`, `documentNumber`, `city`,
  `branchOffice`. (La tabla oficial marca además `integratorId`, que su propio
  ejemplo `curl` no envía; el SDK no lo exige.)
- **Actualizar agente:** `integratorId`, `email`, `name`, `lastname`, `state`,
  `responseUrl`.

No se validan los `amenities`: sus campos obligatorios y sus enums cambian con
cada tipo de inmueble y la documentación sólo los publica dentro de un selector
interactivo. Consúltalos con `catalogue()->amenities($realEstateTypeId)`.

## Códigos de estado

| Código | Significado |
| --- | --- |
| 200 / 201 | Éxito |
| 400 | Parámetros inválidos o ausentes |
| 401 | API key inválida, o token inválido/expirado |
| 403 | API key inválida o faltante (creación de agentes) |
| 404 | Recurso no encontrado |
| 406 | Credenciales inválidas (sólo endpoint de token) |
| 409 | Cupos de publicación insuficientes |

## Discrepancias de la documentación oficial

Se dejan anotadas porque condicionan decisiones del SDK:

1. **Prefijo de los catálogos.** La tabla «Ambientes Disponibles» de regiones,
   ciudades y características usa `/rest-api/rest-catalogue/…`; los ejemplos
   `curl` y las tablas de zonas, sectores y tipos omiten el `/rest-api`. El SDK
   usa el prefijo largo por defecto y lo deja sobreescribible:
   `new Config($apiKey, cataloguePrefix: '/rest-catalogue')`.
2. **Buscar transacción.** El ejemplo `curl` llama a `/rest-api/transactions/`
   sin id, pero el título y las instrucciones dicen consultar «por su ID». El
   SDK envía `GET /rest-api/transactions/{transactionId}`.
3. **Actualizar agente.** La tabla de campos usa `lastName`, `city` y exige
   `companyId` y `document`; el ejemplo oficial envía `lastname`, `cityId` y
   omite los otros dos. El SDK acepta ambos alias y no exige los campos que el
   propio ejemplo no manda.
4. **Crear agente.** La respuesta de ejemplo trae la clave `"response: "`, con
   dos puntos y espacio. `TransactionReceipt` la tolera.
5. **Despublicar inmueble.** Las instrucciones dicen «incluye el ID en la URL»
   pero el ejemplo lo manda en el cuerpo (`realEstateId`). El SDK sigue el
   ejemplo, que es el que muestra la petición real.

## Pendiente de confirmar con Metrocuadrado

1. Especificación OpenAPI/Swagger en JSON para alimentar `SchemaCatalog` y
   `PayloadValidator` (hoy `resources/openapi/` está vacío).
2. Tabla completa de `amenities` obligatorias por tipo de inmueble.
3. Paginación de los listados de inmuebles y agentes: la documentación no
   menciona ningún parámetro.
4. Formato del payload que se entrega en el `responseUrl` y si va firmado.
5. Claves de error y headers de correlación reales, para afinar
   `ApiException::defaultCode()` y `trackingId()`.

---

<p align="center"><sub>Parte del SDK <a href="https://packagist.org/packages/homlity/sdk-metrocuadrado"><code>homlity/sdk-metrocuadrado</code></a>, mantenido por <a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">homlity.com/desarrolladores</a></sub></p>
