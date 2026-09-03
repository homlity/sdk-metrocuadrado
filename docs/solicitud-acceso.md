<p align="right"><sub><a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">Portal de desarrolladores</a></sub></p>

# Solicitud de acceso a la API de integradores

Borrador para el equipo de integraciones de Metrocuadrado (El Tiempo Casa
Editorial). Ajusta los datos entre corchetes.

---

**Asunto:** Solicitud de acceso a la API de integradores — [Empresa]

Buen día,

Somos [Empresa / plataforma], [una línea sobre el negocio: p. ej. plataforma de
gestión inmobiliaria con N inmobiliarias activas en Colombia]. Estamos
desarrollando una integración para sincronizar automáticamente los inmuebles de
nuestros clientes con Metrocuadrado, y necesitamos acceso a la API de
integradores.

Agradecemos nos indiquen el proceso comercial y técnico para habilitarla. Para
avanzar del lado técnico, necesitaríamos:

1. **Especificación de la API** en OpenAPI/Swagger (JSON), o el documento
   técnico del portal de integradores.
2. **URLs base** de producción y de QA/sandbox.
3. **Esquema de autenticación**: nombre exacto del header o flujo OAuth, y cómo
   se obtiene y renueva la credencial.
4. **Recursos y operaciones** expuestos (inmuebles, clientes/agentes,
   categorías, ubicaciones, y cualquier otro).
5. **Catálogo de enums** con sus valores literales: tipo de inmueble, tipo de
   oferta/negocio, estado de publicación, estrato y antigüedad.
6. **Campos requeridos** de cada operación de escritura, y los nombres de los
   identificadores (código externo del integrador, id de cliente, id de
   publicación).
7. **Procesamiento asíncrono**: si la publicación devuelve una tarea consultable,
   sus estados y cuáles son terminales.
8. **Webhooks**: si existen, los eventos disponibles y el mecanismo de firma o
   verificación de autenticidad.
9. **Formato de errores**: estructura del cuerpo JSON y headers de correlación
   para reportar incidencias.
10. **Credenciales de QA** para pruebas antes de salir a producción.

Quedamos atentos.

[Nombre] — [Cargo]
[Empresa] · [correo] · [teléfono]

---

Conforme llegue cada bloque, se puede ir desbloqueando el SDK por partes: con
(1)–(3) ya se completan `Config` y los módulos de API; (5)–(6) habilitan la
validación local; (7) el polling; (8) los webhooks.

---

<p align="center"><sub>Parte del SDK <a href="https://packagist.org/packages/homlity/sdk-metrocuadrado"><code>homlity/sdk-metrocuadrado</code></a>, mantenido por <a href="https://homlity.com">Homlity</a> · <a href="https://homlity.com/desarrolladores/">homlity.com/desarrolladores</a></sub></p>
