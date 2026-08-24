# Referencia de API — Metrocuadrado

> **Estado: PENDIENTE — falta la especificación oficial.**

## Resultado de la fase de descubrimiento

Se buscó la especificación oficial de la API de integradores de Metrocuadrado en:

- Portal público `metrocuadrado.com` (secciones de publicación e integraciones).
- Búsqueda de portal de desarrolladores / OpenAPI / Swagger propio.
- Búsqueda de especificación de feed XML para integradores y CRMs.
- Repositorios locales del equipo (`/Users/user/Proyectos`), incluidos los SDK de
  otros portales ya integrados.

**Conclusión:** Metrocuadrado no publica documentación abierta de su API de
integradores. Lo único disponible públicamente son (a) el flujo manual de
publicación desde el portal web y (b) integraciones mediadas por terceros
(p. ej. Wasi), que se habilitan solicitando permisos al portal y no exponen la
especificación técnica subyacente. Los "APIs de Metrocuadrado" que aparecen en
buscadores son *scrapers* de terceros (Apify, ZenRows), no la API oficial.

Conforme a la regla de no inventar contratos, **no se ha escrito ni un solo
path, campo, enum ni header de dominio**. La tabla siguiente se completará
cuando llegue la documentación oficial.

## Tabla de endpoints ↔ métodos del SDK

| Método HTTP | Path | `operationId` | Schema | Método del SDK |
| --- | --- | --- | --- | --- |
| _pendiente_ | _pendiente_ | _pendiente_ | _pendiente_ | _pendiente_ |

## Información requerida para desbloquear

1. **Especificación** OpenAPI/Swagger (JSON), o en su defecto el PDF/HTML del
   portal de integradores.
2. **URLs base reales** por entorno: producción, QA/sandbox y mock si existe.
3. **Esquema de autenticación**: nombre exacto del header (o flujo OAuth) y cómo
   se obtiene y renueva la credencial.
4. **Recursos expuestos** y sus operaciones (el equivalente a inmuebles,
   clientes, categorías, ubicaciones, tareas, webhooks).
5. **Enums literales**: tipo de inmueble, tipo de oferta/negocio, estados de
   publicación, estrato, antigüedad y estados de proceso asíncrono.
6. **Campos requeridos** de cada operación de escritura, y los nombres reales de
   los identificadores (código externo del integrador, id de cliente, id de
   publicación).
7. **Mecanismo asíncrono**: ¿la publicación devuelve una tarea consultable por
   polling? Estados y forma de la respuesta.
8. **Webhooks**: ¿existen? Eventos, mecanismo de firma/verificación y formato
   del payload.
9. **Formato de error**: claves del cuerpo JSON y headers de correlación.

## Cómo obtenerla

La API de integradores de Metrocuadrado se entrega bajo acuerdo comercial. La
vía es solicitar acceso al equipo de integraciones del portal (El Tiempo Casa
Editorial), que suele entregar la especificación junto con credenciales de QA.
