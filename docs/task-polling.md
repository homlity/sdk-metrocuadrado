# Operaciones asíncronas y polling

> **Estado: PENDIENTE — falta confirmar si Metrocuadrado procesa las
> publicaciones de forma asíncrona.**

Si la API devuelve una tarea consultable, se implementará `waitUntilSettled()`
con el contrato de referencia:

- `maxAttempts` (default 30), `intervalSeconds` (default 3) e
  `intervalMilliseconds` (tiene prioridad si se pasan ambos).
- `throwOnTimeout` (default `true`); con `false` devuelve el último snapshot
  conocido en lugar de lanzar.
- `sleepFn` inyectable para que los tests no duerman.
- Reintenta ante excepciones transitorias sin abortar el bucle y retorna en
  cuanto el estado es terminal.

Datos que faltan: estados reales del proceso asíncrono (y cuáles son
terminales), forma de la respuesta de consulta, y si algún endpoint devuelve
respuestas cacheadas (para decidir si hace falta *cache buster*).
