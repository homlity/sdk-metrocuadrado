<p align="right"><sub><a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">Portal de desarrolladores</a></sub></p>

# Parámetros de publicación de inmuebles

Fuentes: [Publicar Inmueble](https://d9vdogf3mtx42.cloudfront.net/docs/inmuebles/publicar-inmueble)
y [Actualizar Inmueble](https://d9vdogf3mtx42.cloudfront.net/docs/inmuebles/actualizar-inmueble).

`POST /rest-api/realestate/publish` y `PUT /rest-api/realestate/update` comparten
el mismo cuerpo. La actualización **no es parcial**: hay que enviar el inmueble
completo con los valores finales.

## Campos de primer nivel

| Campo | Tipo | Requerido | Notas |
| --- | --- | :---: | --- |
| `realEstateType` | number | ✅ | Del catálogo de tipos de inmueble |
| `realEstateOffer` | number | ✅ | Del catálogo de tipos de negocio |
| `price` | number | ✅ | Mín. 100.000 · máx. 9.999.999.999.999 |
| `city` | string/number | ✅ | ID del catálogo de ciudades |
| `neighborhood` | string | ✅ | Nombre del barrio |
| `neighborhoodId` | number | ⚠️ | Opcional hoy, **obligatorio próximamente**. Del catálogo de barrios; si no existe, la transacción se rechaza de forma asíncrona con 400 |
| `reference1` | string | ✅ | Referencia del integrador |
| `images` | array | ✅ | URLs. En actualización reemplazan a las existentes: mín. 3, máx. 20 |
| `amenities` | object | ✅ | Depende del tipo de inmueble; ver abajo |
| `responseUrl` | string | ✅ | Callback donde llega el resultado |
| `administration` | number | — | Mín. 10.000 · máx. 9.999.999.999.999 |
| `comments` | string | — | Máx. 1.000 caracteres, sin HTML |
| `stratum` | number | — | 1-6 · 7 = Comercial · 8 = Rural |
| `address` | string | — | |
| `agentId` | number | — | Debe existir ya (ver `agents()->all()`) |
| `latitude` / `longitude` | string/number | — | Máx. 10 decimales |
| `video` | string | — | URL |
| `integratorId` | number | — | Documentado sólo en actualización |
| `realEstateId` | string | — | Sólo en actualización; la API lo deduce del JWT |

El ejemplo oficial envía además `zone` y `sector`, que no aparecen en la tabla
de campos. El SDK no los exige ni los filtra: lo que pases en el array llega tal
cual.

## Amenities

`amenities` es un objeto cuyos campos obligatorios y enums **cambian con cada
tipo de inmueble** (Apartamento, Casa, Oficina, Casalote, Consultorio, Local
Comercial, Finca, Bodega, Edificio de Apartamentos, Apartaestudio, Lote). La
documentación los publica dentro de un selector interactivo, no como tabla
estática, así que el SDK **no los valida**: consulta los de tu tipo con

```php
$client->catalogue()->amenities($realEstateTypeId);
```

Obligatorios para **Apartamento**, según la documentación:

| Campo | Tipo | Valores |
| --- | --- | --- |
| `builtTime` | string | `Remodelado` · `Entre 0 y 5 años` · `Entre 5 y 10 años` · `Entre 10 y 20 años` · `Más de 20 años` |
| `rooms` | integer | 1-20 |
| `bathrooms` | integer | 0-20 |
| `garages` | integer | 0-100 |
| `builtArea` | double | 1-9999999.99 |
| `area` | double | 1-9999999.99 |

Opcionales del mismo tipo, con sus enums: `surveillanceType`
(`0` · `12hrs` · `24hrs`), `view` (`Interior` · `Exterior`), `floorNumber`
(1-999), `deposits` (1-20), `lifts` (0-4) y una larga lista de booleanos
(`pool`, `gym`, `elevator`, `furnished`, `petsAllowed`, `nearbyPark`…).

## Listados

`GET /rest-api/realestate?status={P|U}` es el único listado documentado, y su
único parámetro es `status`:

```php
$client->realEstate()->published();    // status=P
$client->realEstate()->unpublished();  // status=U
```

> **Pendiente de la documentación oficial:** paginación de los listados y tabla
> completa de amenities por tipo de inmueble.

---

<p align="center"><sub>Parte del SDK <a href="https://packagist.org/packages/homlity/sdk-metrocuadrado"><code>homlity/sdk-metrocuadrado</code></a>, mantenido por <a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">homlity.com/desarrolladores</a></sub></p>
