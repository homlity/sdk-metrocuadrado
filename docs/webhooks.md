# Webhooks

> **Estado: PENDIENTE — no está confirmado que Metrocuadrado ofrezca webhooks.**

El SDK **no** incluye módulo de webhooks porque hacerlo requeriría inventar el
mecanismo de verificación, y una verificación de firma inventada es peor que no
tener ninguna: daría una falsa sensación de autenticidad.

Para implementarlo se necesita de la documentación oficial:

- Si existen webhooks y cómo se suscribe un endpoint (¿hay `GET` de la
  suscripción activa, o hay que aplicar el patrón *desired state*?).
- Catálogo de eventos.
- **Mecanismo de verificación de autenticidad**: firma HMAC (algoritmo, header,
  qué se firma exactamente) o token compartido (nombre del header).
- Formato del payload de notificación.

Cuando llegue esa información, la implementación seguirá el diseño de
referencia: `WebhookSubscription` (construye y valida el payload),
`WebhookNotification::fromRequest()` / `fromGlobals()`, comparación en tiempo
constante con `hash_equals`, y `SubscriptionResult` para la suscripción
idempotente.
