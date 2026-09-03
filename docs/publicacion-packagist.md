<p align="right"><sub><a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">Portal de desarrolladores</a></sub></p>

# Publicación en Packagist

El paquete se distribuye como [`homlity/sdk-metrocuadrado`](https://packagist.org/packages/homlity/sdk-metrocuadrado).

## Qué declara `composer.json`

| Clave | Valor | Por qué importa |
| --- | --- | --- |
| `name` | `homlity/sdk-metrocuadrado` | Es el nombre de instalación: `composer require homlity/sdk-metrocuadrado` |
| `homepage` | `https://homlity.com/desarrolladores/` | Enlace «Homepage» de la ficha de Packagist |
| `support.docs` | `docs/referencia-metodos.md` | La referencia de métodos, enlazada desde la ficha |
| `keywords` | `homlity`, `metrocuadrado`, `inmuebles`, `proptech`… | Descubrimiento por búsqueda |
| `license` | `MIT` | Debe coincidir con [`LICENSE`](../LICENSE) |
| `extra.branch-alias` | `dev-main` → `1.x-dev` | Permite requerir `1.x-dev` antes de la primera etiqueta |

`.gitattributes` marca `tests/` y la configuración de PHPUnit como `export-ignore`:
no viajan en el zip que Packagist entrega. `docs/` y `examples/` **sí** se
distribuyen, porque el README enlaza a ellos.

## Alta inicial

1. Publica el repositorio en `https://github.com/homlity/sdk-metrocuadrado`.
2. Entra en <https://packagist.org/packages/submit> con la cuenta de Homlity y pega
   la URL del repositorio.
3. Activa el webhook de GitHub que Packagist propone (Settings → Webhooks), para que
   cada etiqueta nueva se publique sola.

## Publicar una versión

Packagist deriva las versiones de las etiquetas de git, siguiendo
[SemVer](https://semver.org):

```bash
composer validate --strict
composer test

git tag -a v1.0.0 -m "Primera versión estable"
git push origin v1.0.0
```

Criterio de versionado para este SDK:

- **PATCH** (`1.0.1`) — correcciones que no cambian ninguna firma pública.
- **MINOR** (`1.1.0`) — métodos o parámetros opcionales nuevos; endpoints que
  Metrocuadrado publique y el SDK envuelva.
- **MAJOR** (`2.0.0`) — cambios de firma, de tipos de retorno o del comportamiento
  documentado; por ejemplo, activar la validación estricta de `PayloadValidator`
  cuando llegue el snapshot OpenAPI.

## Antes de etiquetar

- [ ] `composer validate --strict` sin avisos
- [ ] `composer test` en verde (la suite no toca la red)
- [ ] La referencia de [métodos](referencia-metodos.md) refleja las firmas reales
- [ ] El README instala con el nombre correcto del paquete
- [ ] `LICENSE` y `composer.json` declaran la misma licencia

<p align="center"><sub>Parte del SDK <a href="https://packagist.org/packages/homlity/sdk-metrocuadrado"><code>homlity/sdk-metrocuadrado</code></a>, mantenido por <a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">homlity.com/desarrolladores</a></sub></p>
