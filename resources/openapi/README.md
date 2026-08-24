# Snapshot del OpenAPI oficial

Este directorio debe contener el snapshot **versionado** de la especificación
oficial de Metrocuadrado, con el nombre:

```
metrocuadrado-<nombre-oficial>-<version>.json
```

`SchemaCatalog` lo resuelve automáticamente en runtime (busca un único
`metrocuadrado-*.json`) y **falla ruidosamente** si no lo encuentra. El SDK no
asume ningún esquema: sin este archivo, la validación local no puede operar.

Estado actual: **ausente**. Ver `docs/api-reference.md` para el detalle de la
información que falta y cómo obtenerla.
