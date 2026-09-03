<p align="center">
  <strong>Homlity</strong> · <a href="https://homlity.com">homlity.com</a> ·
  <a href="https://homlity.com/desarrolladores/">Portal de desarrolladores</a>
</p>

# Referencia de métodos

Referencia completa y ejecutable de la superficie pública del SDK
`homlity/sdk-metrocuadrado`: qué hace cada método, qué recibe, qué devuelve,
qué lanza y cómo se usa.

Índice por clase:

- [`MetrocuadradoClient`](#metrocuadradoclient) — la fachada
- [`Config`](#config) — credenciales, hosts y timeouts
- [`Auth\Credentials`](#authcredentials) — usuario de la inmobiliaria
- [`Auth\AccessToken`](#authaccesstoken) — el JWT
- [`Auth\TokenProviderInterface`](#authtokenproviderinterface) y sus dos implementaciones
- [`Api\AuthApi`](#apiauthapi) — emisión de tokens
- [`Api\CatalogueApi`](#apicatalogueapi) — 11 catálogos
- [`Api\AgentsApi`](#apiagentsapi) — agentes
- [`Api\OfficesApi`](#apiofficesapi) — sucursales
- [`Api\RealEstateApi`](#apirealestateapi) — inmuebles
- [`Api\TransactionsApi`](#apitransactionsapi) — transacciones asíncronas
- [`Data\TransactionReceipt`](#datatransactionreceipt) y [`Data\RealEstateStatus`](#datarealestatestatus)
- [`Http\*`](#http) — transporte, respuesta y decorador de JWT
- [`Exception\*`](#exception) — jerarquía y diagnóstico
- [`Schema\*`](#schema) — validación dirigida por OpenAPI
- [`Api\BaseApi`](#apibaseapi) — utilidades para extender el SDK

Convenciones de esta referencia: los tipos son los reales de PHP 8.1; «⏳ asíncrono»
marca las operaciones que devuelven un `TransactionReceipt` y notifican el resultado
en el `responseUrl`; «🔑 JWT» marca los endpoints que además de la API key exigen token.

---

## `MetrocuadradoClient`

`Metrocuadrado\Sdk\MetrocuadradoClient`

La fachada: se construye una vez con la `Config` y desde ahí cuelga un método por
recurso. Cada submódulo se instancia de forma perezosa y se cachea, así que llamar
`$client->catalogue()` cien veces no crea cien objetos.

### `__construct()`

```php
public function __construct(
    Config $config,
    ?HttpClientInterface $httpClient = null,
    ?SchemaCatalog $schemaCatalog = null,
    ?TokenProviderInterface $tokenProvider = null
)
```

**Para qué sirve.** Montar el SDK. Los tres parámetros opcionales son puntos de
inyección: sirven para tests (dobles sin red), para reemplazar el transporte por
uno propio (Guzzle, Symfony HttpClient) o para compartir el token entre peticiones
con un proveedor cacheado en Redis.

| Parámetro | Por defecto | Efecto |
| --- | --- | --- |
| `$config` | — | Obligatoria. Aporta API key, hosts y credenciales |
| `$httpClient` | `new CurlHttpClient($config)` | Transporte base, **sin** el decorador de JWT |
| `$schemaCatalog` | perezoso | Sólo se construye si alguien llama `schemaCatalog()` |
| `$tokenProvider` | `CredentialsTokenProvider` si la `Config` trae `Credentials`; `null` si no | Quién emite y renueva el JWT |

```php
use Metrocuadrado\Sdk\Auth\Credentials;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\MetrocuadradoClient;

$client = new MetrocuadradoClient(Config::production(
    apiKey: getenv('METROCUADRADO_API_KEY'),
    credentials: new Credentials(
        username: getenv('METROCUADRADO_USERNAME'),
        password: getenv('METROCUADRADO_PASSWORD'),
        identification: getenv('METROCUADRADO_IDENTIFICATION'),
    ),
));
```

### `config(): Config`

Devuelve la configuración con la que se construyó el cliente. Útil para leer la URL
efectiva sin recalcularla.

```php
$client->config()->tokenUrl();   // https://third-party-apis.metrocuadrado.com/v1/api/core/oauth2/tokens
$client->config()->baseUrl();    // https://www.metrocuadrado.com
```

### `httpClient(): HttpClientInterface`

El transporte con el que hablan los módulos de recurso. Si hay proveedor de tokens
devuelve un `AuthenticatedHttpClient` —JWT en el header `token`, renovación y
reintento único ante un 401—; si no lo hay, devuelve el transporte pelado.

**Cuándo usarlo directamente:** para llamar a un endpoint que el SDK todavía no
envuelve, sin renunciar a la autenticación.

```php
$response = $client->httpClient()->request('GET', '/rest-api/algun-endpoint-nuevo', [
    'query' => ['status' => 'P'],
]);

$response->statusCode();   // 200
$response->json();         // array|null
```

### `transport(): HttpClientInterface`

El transporte **sin** decorar: sólo lleva la API key. Es el que usa internamente el
emisor de tokens. Úsalo cuando quieras garantizar que una petición sale sin JWT.

```php
$client->transport()->request('GET', '/rest-api/rest-catalogue/regions/');
```

### `auth(): AuthApi`

Acceso al emisor de tokens en crudo. En el uso normal no hace falta: `token()` ya
gestiona emisión, caché y renovación.

```php
$token = $client->auth()->token($credentials);   // fuerza una emisión nueva
```

### `catalogue(): CatalogueApi`

Catálogos (regiones, ciudades, zonas, sectores, barrios, tipos, características).
No consumen JWT: les basta la API key.

### `agents(): AgentsApi` · `offices(): OfficesApi` · `realEstate(): RealEstateApi` · `transactions(): TransactionsApi`

Los cuatro módulos protegidos. Todos exigen 🔑 JWT, que el SDK inyecta solo.

```php
$client->agents()->all();
$client->offices()->all();
$client->realEstate()->published();
$client->transactions()->find($transactionId);
```

### `tokenProvider(): ?TokenProviderInterface`

El proveedor de tokens activo, o `null` si la `Config` no traía credenciales ni se
inyectó uno. Sirve para operar sobre la caché:

```php
$client->tokenProvider()?->forget();    // descarta el token cacheado
$client->tokenProvider()?->refresh();   // fuerza uno nuevo
```

### `token(): AccessToken`

**Para qué sirve.** Obtener el JWT vigente: lo pide la primera vez, lo reutiliza
mientras dure y lo renueva cuando le quedan menos de 60 segundos.

**Lanza** `AuthException` si no hay proveedor de tokens configurado (`Config` sin
`Credentials` y sin `tokenProvider` inyectado), y también si las credenciales son
rechazadas (406).

```php
$token = $client->token();

$token->idToken();      // "eyJhbGciOiJIUzI1NiIs…"
$token->expiresAt();    // 1756900000 (timestamp Unix)
$token->isExpired();    // false

$client->token();       // reutiliza el cacheado: no gasta un request
```

### `schemaCatalog(): SchemaCatalog`

Carga perezosa del snapshot OpenAPI de `resources/openapi/`. **Lanza**
`RuntimeException` si el archivo no está presente —hoy es el caso—, de forma que el
cliente sigue siendo instanciable mientras la especificación oficial no esté
disponible.

---

## `Config`

`Metrocuadrado\Sdk\Config`

Credenciales, hosts y timeout. La API vive en **dos hosts**: el emisor de tokens y
el de recursos, por eso hay dos URLs base.

### `Config::production()` y `Config::development()`

```php
public static function production(string $apiKey, ?Credentials $credentials = null, int $timeoutSeconds = 30): self
public static function development(string $apiKey, ?Credentials $credentials = null, int $timeoutSeconds = 30): self
```

**Para qué sirven.** Son la vía normal de construir la configuración: fijan los dos
hosts del entorno correspondiente. Sin `$credentials` el SDK sólo puede llamar a lo
que no exige JWT (los catálogos).

```php
$prod = Config::production(getenv('METROCUADRADO_API_KEY'), $credentials);
$dev  = Config::development(getenv('METROCUADRADO_API_KEY'), $credentials, timeoutSeconds: 60);

// Sólo catálogos, sin credenciales de inmobiliaria:
$soloCatalogos = Config::production(getenv('METROCUADRADO_API_KEY'));
```

### `__construct()`

```php
public function __construct(
    string $apiKey,
    string $baseUrl = self::BASE_URL_PRODUCTION,
    string $authHeaderName = self::API_KEY_HEADER,
    int $timeoutSeconds = 30,
    ?Credentials $credentials = null,
    ?string $authBaseUrl = null,
    ?string $cataloguePrefix = null
)
```

**Para qué sirve.** Los casos que las fábricas no cubren: apuntar a un mock o a un
proxy, o corregir el prefijo de catálogos si Metrocuadrado confirma el corto.

**Lanza** `InvalidArgumentException` con API key vacía, URL base o header en blanco,
timeout ≤ 0, o `authBaseUrl`/`cataloguePrefix` en blanco.

```php
// Contra un mock local, con el prefijo de catálogos corto.
$config = new Config(
    apiKey: 'test-key',
    baseUrl: 'http://localhost:8080',
    authBaseUrl: 'http://localhost:8080',
    cataloguePrefix: '/rest-catalogue',
);
```

### Accesores

| Método | Devuelve | Para qué |
| --- | --- | --- |
| `apiKey(): string` | La API key | Diagnóstico; no la registres en logs |
| `baseUrl(): string` | Host de recursos, sin barra final | Construir URLs propias |
| `authBaseUrl(): string` | Host del emisor de tokens | Igual, para el token |
| `tokenUrl(): string` | URL absoluta del endpoint de token | Depurar el flujo de auth |
| `cataloguePrefix(): string` | Prefijo de catálogos, sin barra final | Verificar qué prefijo está activo |
| `timeoutSeconds(): int` | Timeout de conexión y lectura | — |
| `credentials(): ?Credentials` | Credenciales o `null` | — |
| `hasCredentials(): bool` | Si puede emitir JWT | Ramificar según el modo |
| `authHeaders(): array<string,string>` | `['x-api-key' => '…']` | Lo inyecta el transporte en cada request |

```php
if (!$client->config()->hasCredentials()) {
    // Sólo catálogos disponibles.
}
```

### Constantes

| Constante | Valor |
| --- | --- |
| `BASE_URL_PRODUCTION` | `https://www.metrocuadrado.com` |
| `BASE_URL_DEVELOPMENT` | `https://ptec-core-dev.metrocuadrado.com` |
| `AUTH_BASE_URL_PRODUCTION` | `https://third-party-apis.metrocuadrado.com` |
| `AUTH_BASE_URL_DEVELOPMENT` | `https://ptec-core-dev-third-party-apis.metrocuadrado.com` |
| `TOKEN_PATH` | `/v1/api/core/oauth2/tokens` |
| `REST_API_PREFIX` | `/rest-api` |
| `CATALOGUE_PREFIX` | `/rest-api/rest-catalogue` |
| `API_KEY_HEADER` | `x-api-key` |
| `TOKEN_HEADER` | `token` (no es `Authorization`) |

---

## `Auth\Credentials`

`Metrocuadrado\Sdk\Auth\Credentials`

Las credenciales de la inmobiliaria que exige el endpoint de token. Objeto de valor
inmutable que **nunca** expone la contraseña en volcados de depuración.

### `__construct(string $username, string $password, string $identification)`

**Para qué sirve.** Validar de una vez que los tres datos están presentes, antes de
gastar un request. **Lanza** `InvalidArgumentException` si alguno viene vacío.

```php
$credentials = new Credentials(
    username: 'inmobiliaria@ejemplo.com',   // email de la inmobiliaria
    password: getenv('METROCUADRADO_PASSWORD'),
    identification: '900123456',            // NIT o documento
);
```

### `username(): string` · `identification(): string`

Los dos datos no sensibles. **No existe `password()` a propósito**: la contraseña
sólo sale del objeto por `toArray()`, camino del emisor de tokens.

### `toArray(): array{username: string, password: string, identification: string}`

El cuerpo JSON tal como lo espera `POST /v1/api/core/oauth2/tokens`.

### `__debugInfo(): array`

Enmascara la contraseña como `***`, de modo que `var_dump($credentials)` es seguro
en cualquier entorno.

```php
var_dump($credentials);
// ['username' => 'inmobiliaria@ejemplo.com', 'password' => '***', 'identification' => '900123456']
```

---

## `Auth\AccessToken`

`Metrocuadrado\Sdk\Auth\AccessToken`

El JWT y su vigencia. Vive una hora.

### `__construct(string $idToken, string $tokenType = 'Bearer', int $expiresIn = 3600, ?int $issuedAt = null)`

**Lanza** `InvalidArgumentException` si el token viene vacío. `$issuedAt` por
defecto es `time()`.

### `AccessToken::fromApiPayload(array $payload, ?int $issuedAt = null): self`

**Para qué sirve.** Construir el token desde la respuesta del emisor. Acepta tanto
el sobre completo `{"data": {...}}` como el objeto interior, y aplica valores por
defecto (`Bearer`, 3600 s) si faltan.

**Lanza** `InvalidArgumentException` si no hay `id_token`.

```php
$token = AccessToken::fromApiPayload([
    'data' => ['id_token' => 'eyJhbGciOi…', 'token_type' => 'Bearer', 'expires_in' => 3600],
]);
```

### Accesores y vigencia

| Método | Devuelve |
| --- | --- |
| `idToken(): string` | El JWT que viaja en el header `token` |
| `tokenType(): string` | `Bearer` (informativo: la API **no** usa `Authorization`) |
| `expiresIn(): int` | Segundos de vida declarados |
| `issuedAt(): int` | Timestamp de emisión |
| `expiresAt(): int` | `issuedAt + expiresIn` |
| `isExpired(int $leewaySeconds = 60, ?int $now = null): bool` | Si está caducado **o le queda menos que el margen** |
| `__toString(): string` | El `idToken`, para interpolar en un header |

```php
if ($token->isExpired(leewaySeconds: 120)) {
    $token = $client->tokenProvider()->refresh();
}

$headers = ['token' => (string) $token];
```

### `__debugInfo(): array`

Trunca el JWT a sus 8 primeros caracteres: `var_dump()` de un token nunca filtra la
credencial completa.

---

## `Auth\TokenProviderInterface`

`Metrocuadrado\Sdk\Auth\TokenProviderInterface`

```php
public function token(): AccessToken;    // vigente: lo obtiene o renueva si hace falta
public function refresh(): AccessToken;  // fuerza uno nuevo, descartando el cacheado
```

**Para qué sirve implementarla.** La caché por defecto es de proceso, así que en una
app web se pide un token por petición HTTP. Implementando esta interfaz se comparte
entre procesos (APCu, Redis, base de datos):

```php
final class RedisTokenProvider implements TokenProviderInterface
{
    public function __construct(
        private readonly CredentialsTokenProvider $inner,
        private readonly \Redis $redis,
    ) {
    }

    public function token(): AccessToken
    {
        $cached = $this->redis->get('m2:token');
        if (is_string($cached) && $cached !== '') {
            $token = new AccessToken($cached, expiresIn: (int) $this->redis->ttl('m2:token'));
            if (!$token->isExpired()) {
                return $token;
            }
        }

        return $this->refresh();
    }

    public function refresh(): AccessToken
    {
        $token = $this->inner->refresh();
        $this->redis->setex('m2:token', $token->expiresIn(), $token->idToken());

        return $token;
    }
}

$client = new MetrocuadradoClient($config, tokenProvider: $redisTokenProvider);
```

### `Auth\CredentialsTokenProvider`

La implementación por defecto: pide el token con las credenciales y lo reutiliza
durante su hora de vida.

```php
public function __construct(AuthApi $authApi, Credentials $credentials, int $leewaySeconds = 60)
```

**Lanza** `InvalidArgumentException` si el margen es negativo.

| Método | Para qué |
| --- | --- |
| `token(): AccessToken` | Token vigente; emite sólo si no hay o está por caducar |
| `refresh(): AccessToken` | Fuerza una emisión nueva y la cachea |
| `forget(): void` | Descarta el cacheado **sin** pedir otro (útil tras un 401 manual) |
| `cachedToken(): ?AccessToken` | Inspecciona la caché sin disparar ninguna llamada |

```php
$provider = new CredentialsTokenProvider($client->auth(), $credentials, leewaySeconds: 120);

$provider->cachedToken();   // null: todavía no ha pedido nada
$provider->token();         // emite
$provider->cachedToken();   // el mismo AccessToken
$provider->forget();        // la próxima llamada a token() vuelve a emitir
```

### `Auth\StaticTokenProvider`

Envuelve un JWT obtenido por fuera del SDK. **No sabe renovar**: `refresh()` lanza
`AuthException`, y por eso `AuthenticatedHttpClient` devuelve el 401 original en vez
de reintentar.

```php
$client = new MetrocuadradoClient(
    Config::production($apiKey),
    tokenProvider: new StaticTokenProvider($jwtDeOtroServicio),
);
```

---

## `Api\AuthApi`

`Metrocuadrado\Sdk\Api\AuthApi` — `POST {authBaseUrl}/v1/api/core/oauth2/tokens`

Único endpoint que no exige JWT: le basta la API key.

### `token(Credentials $credentials): AccessToken`

**Para qué sirve.** Emitir un token nuevo. **Cada llamada gasta un request**: para
reutilizar y renovar, usa `MetrocuadradoClient::token()` o
`CredentialsTokenProvider`.

**Lanza**

- `AuthException` si la API responde `406` (credenciales inválidas; el mensaje cita
  el `username`, jamás la contraseña), si el cuerpo no es JSON o si no trae `id_token`.
- `ApiException` para cualquier otro status no 2xx.
- `TransportException` si no hubo respuesta (timeout, DNS, TLS).

```php
use Metrocuadrado\Sdk\Exception\AuthException;

try {
    $token = $client->auth()->token($credentials);
} catch (AuthException $e) {
    // Credenciales rechazadas o respuesta inesperada del emisor.
}
```

### `tokenUrl(): string`

La URL absoluta contra la que emite. Útil en tests y al depurar entornos.

---

## `Api\CatalogueApi`

`Metrocuadrado\Sdk\Api\CatalogueApi`

Los once catálogos. **Ninguno exige JWT** —el SDK marca sus peticiones como no
autenticadas, así que no gastan token—, y todos devuelven ya desenvuelto el
contenido de `data`.

La jerarquía territorial es `región → ciudad → zona → sector → barrio`.

### `regions(): array`

`GET /rest-catalogue/regions/` — departamentos de Colombia. Punto de entrada de la
jerarquía territorial.

```php
$regions = $client->catalogue()->regions();
// [['id' => 1, 'name' => 'Amazonas'], ['id' => 2, 'name' => 'Antioquia'], …]
```

### `cities(int $regionId): array`

`GET /rest-catalogue/cities/?regionId={id}` — ciudades de una región. El `id` que
devuelve es el que espera el campo `city` de una publicación.

```php
$cities = $client->catalogue()->cities(regionId: 2);
$cityId = (int) $cities[0]['id'];
```

### `zones(int $cityId): array`

`GET /rest-catalogue/zones/?cityId={id}` — zonas de una ciudad (norte, sur,
occidente…). El ejemplo oficial de publicación envía `zone`, aunque la tabla de
campos no lo liste.

```php
$zones = $client->catalogue()->zones(cityId: 11001);
```

### `sectors(int $zoneId): array`

`GET /rest-catalogue/sectors/?zoneId={id}` — sectores de una zona, el nivel
inmediatamente superior al barrio.

```php
$sectors = $client->catalogue()->sectors(zoneId: 5);
```

### `neighborhoodsByCity(int $cityId): array`

`GET /rest-catalogue/neighborhoods/?cityId={id}` — todos los barrios de una ciudad.
Puede ser una lista larga; si sólo buscas uno, `searchNeighborhoods()` es más barato
de procesar.

```php
$neighborhoods = $client->catalogue()->neighborhoodsByCity(cityId: 11001);
```

### `neighborhoodsBySector(int $sectorId): array`

`GET /rest-catalogue/neighborhoods/?sectorId={id}` — los barrios de un sector
concreto. Es la vía natural si ya recorriste la jerarquía completa.

```php
$neighborhoods = $client->catalogue()->neighborhoodsBySector(sectorId: 42);
```

### `neighborhood(int $neighborhoodId): mixed`

`GET /rest-catalogue/neighborhoods/{id}` — un barrio por id. **Devuelve `null`**
cuando el barrio no existe o no está activo: en ese caso la API responde 200 con
cuerpo vacío, no un 404.

Sirve para validar un `neighborhoodId` **antes** de publicar; si el id no existe, la
publicación se rechaza de forma asíncrona con un 400 en el `responseUrl`, mucho más
tarde y más difícil de diagnosticar.

```php
if ($client->catalogue()->neighborhood($neighborhoodId) === null) {
    throw new RuntimeException("El barrio {$neighborhoodId} no existe o no está activo.");
}
```

### `searchNeighborhoods(string $query, int $cityId): array`

`GET /rest-catalogue/neighborhoods/search?q={texto}&cityId={id}` — búsqueda por
texto dentro de una ciudad. Es la forma de resolver el `neighborhoodId` cuando lo
que tienes es el nombre del barrio escrito por un usuario.

**Lanza** `InvalidArgumentException` si la consulta tiene menos de 2 caracteres —la
comprobación es local, no gasta request; la API respondería 400.

```php
$matches = $client->catalogue()->searchNeighborhoods('carbonel', cityId: 11001);
$neighborhoodId = (int) ($matches[0]['id'] ?? 0);
```

### `businessTypes(): array`

`GET /rest-catalogue/businesstypes/` — tipos de negocio: venta, arriendo, venta y
arriendo. Su `id` alimenta el campo `realEstateOffer`.

```php
$offers = $client->catalogue()->businessTypes();
```

### `realEstateTypes(): array`

`GET /rest-catalogue/realestatetypes/` — tipos de inmueble (apartamento, casa,
oficina, lote, bodega…). Su `id` alimenta `realEstateType` y determina **qué
amenities son obligatorias**.

```php
$types = $client->catalogue()->realEstateTypes();
```

### `amenities(int $realEstateTypeId): array`

`GET /rest-catalogue/amenities/?realEstateType={id}` — las características válidas
para un tipo de inmueble, con sus nombres y valores admitidos.

**Consúltalo siempre antes de publicar un tipo nuevo:** el SDK no valida el objeto
`amenities` porque su forma cambia con cada tipo, así que este catálogo es la única
fuente fiable de qué campos enviar.

```php
$amenities = $client->catalogue()->amenities($apartamentoTypeId);
```

### `prefix(): string`

El prefijo con el que está construyendo las rutas (`/rest-api/rest-catalogue` por
defecto). Sirve para verificar la configuración cuando un catálogo responde 404.

---

## `Api\AgentsApi`

`Metrocuadrado\Sdk\Api\AgentsApi` — 🔑 JWT en los tres métodos.

### `all(): array`

`GET /rest-api/agents/` — los agentes de la inmobiliaria. Devuelve siempre una
lista, aunque la API responda un objeto suelto.

De aquí sale el `agentId` que se asigna a un inmueble al publicarlo.

```php
foreach ($client->agents()->all() as $agent) {
    printf("%s %s <%s>\n", $agent['name'], $agent['lastname'] ?? '', $agent['email']);
}
```

### `create(array $agent): TransactionReceipt` ⏳

`POST /rest-api/agents/` — da de alta un agente.

**Campos obligatorios** (validados en local, antes de gastar el request): `email`,
`name`, `lastname` (o `lastName`), `documentNumber`, `city` (o `cityId`) y
`branchOffice`.

**Lanza** `InvalidArgumentException` citando exactamente lo que falta.

```php
$receipt = $client->agents()->create([
    'email' => 'agente@inmobiliaria.com',
    'name' => 'Laura',
    'lastname' => 'Restrepo',
    'documentNumber' => '1020304050',
    'city' => 11001,
    'branchOffice' => 'Sede Norte',
    'phone' => '3001234567',
    'responseUrl' => 'https://tu-dominio.com/api/metrocuadrado/callback',
]);

$receipt->transactionId();   // el resultado definitivo llega al responseUrl
```

### `update(string|int $agentId, array $agent): TransactionReceipt` ⏳

`PUT /rest-api/agents/{agentId}` — actualiza un agente existente. `$agentId` se
escapa antes de interpolarse en la URL.

**Campos obligatorios:** `integratorId`, `email`, `name`, `lastname` (o `lastName`),
`state` y `responseUrl`. `state` es lo que permite desactivar un agente sin borrarlo.

```php
$receipt = $client->agents()->update(98765, [
    'integratorId' => 'INT-001',
    'email' => 'agente@inmobiliaria.com',
    'name' => 'Laura',
    'lastname' => 'Restrepo',
    'state' => 'INACTIVE',
    'responseUrl' => 'https://tu-dominio.com/api/metrocuadrado/callback',
]);
```

---

## `Api\OfficesApi`

`Metrocuadrado\Sdk\Api\OfficesApi`

### `all(): array` 🔑

`GET /rest-api/offices/` — las sucursales de la inmobiliaria. Es de donde sale el
valor de `branchOffice` que exige la creación de agentes.

```php
$offices = $client->offices()->all();
```

---

## `Api\RealEstateApi`

`Metrocuadrado\Sdk\Api\RealEstateApi` — 🔑 JWT en todos los métodos.

El módulo central: publicar, actualizar, despublicar y consultar inmuebles. Las tres
operaciones de escritura son ⏳ asíncronas.

### `listByStatus(RealEstateStatus|string $status): array`

`GET /rest-api/realestate?status={P|U}` — inmuebles filtrados por estado. Acepta el
enum o su valor literal.

**Lanza** `ValueError` si la cadena no es `P` ni `U`.

```php
use Metrocuadrado\Sdk\Data\RealEstateStatus;

$client->realEstate()->listByStatus(RealEstateStatus::Published);
$client->realEstate()->listByStatus('U');   // equivalente a unpublished()
```

### `published(): array` · `unpublished(): array`

Atajos legibles de `listByStatus()` para `status=P` y `status=U`. Son la vía normal:
usa `listByStatus()` sólo cuando el estado sea una variable.

```php
$activos = $client->realEstate()->published();
$bajas   = $client->realEstate()->unpublished();
```

### `find(string|int $propertyId): mixed`

`GET /rest-api/realestate/{propertyId}` — el detalle de un inmueble. El id se escapa
antes de interpolarse en la URL.

**Lanza** `InvalidArgumentException` si el id viene vacío, y `NotFoundException` si
la API responde 404.

```php
$property = $client->realEstate()->find('11222-M4137000');
```

### `publish(array $property): TransactionReceipt` ⏳

`POST /rest-api/realestate/publish` — publica un inmueble.

**Campos obligatorios** (validados en local): `realEstateType`, `realEstateOffer`,
`price`, `city`, `images`, `neighborhood`, `reference1`, `responseUrl` y `amenities`.
La tabla completa de campos, rangos y amenities está en
[listing-parameters.md](listing-parameters.md).

**Lanza** `InvalidArgumentException` con la lista de campos que faltan, y
`ConflictException` si la inmobiliaria no tiene cupos de publicación disponibles (409).

La respuesta 201 sólo acusa recibo: el resultado real —incluidos los rechazos, como
un `neighborhoodId` inexistente— llega al `responseUrl`.

```php
$receipt = $client->realEstate()->publish([
    'realEstateType' => 1,                     // catalogue()->realEstateTypes()
    'realEstateOffer' => 1,                    // catalogue()->businessTypes()
    'price' => 350_000_000,
    'city' => '11001',                         // catalogue()->cities()
    'neighborhood' => 'JOSE MARIA CARBONEL',
    'neighborhoodId' => 1234,                  // catalogue()->searchNeighborhoods()
    'address' => 'TV 77 I 71 A 63 SUR',
    'stratum' => 3,
    'reference1' => 'REF-001',                 // tu referencia interna
    'images' => [
        'https://cdn.tu-dominio.com/1.jpg',
        'https://cdn.tu-dominio.com/2.jpg',
        'https://cdn.tu-dominio.com/3.jpg',
    ],
    'amenities' => [
        'builtTime' => 'Entre 0 y 5 años',
        'rooms' => 3,
        'bathrooms' => 2,
        'garages' => 1,
        'builtArea' => 78.5,
        'area' => 78.5,
    ],
    'responseUrl' => 'https://tu-dominio.com/api/metrocuadrado/callback',
]);

$receipt->transactionId();   // "2a0f2cd3-e6ad-4980-8f2a-bbc9047c8629"
```

### `update(array $property): TransactionReceipt` ⏳

`PUT /rest-api/realestate/update` — actualiza un inmueble ya publicado.

**No es una actualización parcial:** hay que enviar el inmueble completo con sus
valores finales, y las `images` **reemplazan** a las existentes (mín. 3, máx. 20).
Exige los mismos campos obligatorios que `publish()`.

```php
$actual = $client->realEstate()->find('11222-M4137000');

$receipt = $client->realEstate()->update([
    ...$actual,                    // parte del estado actual…
    'price' => 340_000_000,        // …y cambia sólo lo que toca
    'responseUrl' => 'https://tu-dominio.com/api/metrocuadrado/callback',
]);
```

### `unpublish(string $realEstateId, string $responseUrl, array $extra = []): TransactionReceipt` ⏳

`PATCH /rest-api/realestate/unpublish` — retira un inmueble del portal. **No lo
elimina**: pasa a estado despublicado y sigue apareciendo en `unpublished()`.

**Lanza** `InvalidArgumentException` si el id o la `responseUrl` vienen vacíos.
`$extra` se fusiona en el cuerpo para campos adicionales que la API acepte.

A menudo resuelve en el acto (`{"id": 12345, "status": "unpublished"}`), y entonces
`isAsynchronous()` es `false`.

```php
$receipt = $client->realEstate()->unpublish(
    '11222-M4137000',
    'https://tu-dominio.com/api/metrocuadrado/callback',
);

if (!$receipt->isAsynchronous()) {
    $receipt->raw();   // ['id' => 12345, 'status' => 'unpublished']
}
```

---

## `Api\TransactionsApi`

`Metrocuadrado\Sdk\Api\TransactionsApi`

### `find(string $transactionId): mixed` 🔑

`GET /rest-api/transactions/{transactionId}` — el estado de una operación asíncrona.

Es la vía **secundaria** de conocer el resultado: la principal es el `responseUrl`.
Úsala para reconciliar transacciones cuyo callback no llegó.

**Lanza** `InvalidArgumentException` si el id viene vacío, y `NotFoundException` si
la transacción no existe.

```php
$receipt = $client->realEstate()->publish($property);

if ($receipt->isAsynchronous()) {
    $transaction = $client->transactions()->find($receipt->transactionId());
}
```

---

## `Data\TransactionReceipt`

`Metrocuadrado\Sdk\Data\TransactionReceipt`

Lo que devuelven las cinco operaciones asíncronas. Normaliza las variantes de la
respuesta oficial, incluida la clave `"response: "` —con dos puntos y espacio— del
ejemplo de creación de agentes.

| Método | Devuelve | Para qué |
| --- | --- | --- |
| `transactionId(): ?string` | El id, o `null` si la API no lo devolvió | Consultar la transacción y conciliar el callback |
| `message(): ?string` | Mensaje legible (`response`, `response: ` o `message`) | Mostrar al usuario / registrar |
| `raw(): array` | El `data` completo tal como llegó | Leer campos que el SDK no modela (`id`, `status`) |
| `isAsynchronous(): bool` | `true` si hay `transactionId` | Decidir si hay que esperar un callback |
| `TransactionReceipt::fromApiPayload(mixed $payload): self` | — | Construirlo desde una respuesta cruda (tests, transporte propio) |

```php
$receipt = $client->realEstate()->publish($property);

if ($receipt->isAsynchronous()) {
    // Guarda el id contra tu inmueble: es lo que te permitirá reconocer el
    // callback cuando llegue al responseUrl.
    $repo->markPending($propertyId, $receipt->transactionId());
} else {
    $repo->markDone($propertyId, $receipt->raw()['status'] ?? 'unknown');
}
```

---

## `Data\RealEstateStatus`

`Metrocuadrado\Sdk\Data\RealEstateStatus` — enum respaldado por string.

| Caso | Valor | Significado |
| --- | --- | --- |
| `RealEstateStatus::Published` | `P` | Publicado y visible en el portal |
| `RealEstateStatus::Unpublished` | `U` | Retirado, pero no eliminado |

```php
$status = RealEstateStatus::from($input);          // ValueError si no es P ni U
$status = RealEstateStatus::tryFrom($input);       // null si no es válido

$client->realEstate()->listByStatus($status ?? RealEstateStatus::Published);
```

---

## `Http\*`

### `Http\HttpClientInterface`

```php
public function request(string $method, string $path, array $options = []): ApiResponse;
```

El punto de extensión del transporte: impleméntala para usar Guzzle, Symfony
HttpClient o un doble de test.

| Opción | Tipo | Efecto |
| --- | --- | --- |
| `query` | `array<string, scalar\|array\|null>` | Query string |
| `headers` | `array<string, string>` | Headers adicionales |
| `json` | `mixed` | Cuerpo serializado como JSON |
| `body` | `string` | Cuerpo en crudo (alternativa a `json`) |
| `authenticated` | `bool` | `false` omite el JWT. Sólo lo interpreta `AuthenticatedHttpClient` |

`$path` puede ser relativo (se resuelve contra `baseUrl()`) o una URL absoluta, como
la del emisor de tokens.

### `Http\CurlHttpClient`

La implementación por defecto, sobre `ext-curl` y sin dependencias de runtime.
Inyecta `x-api-key`, `Accept` y `Content-Type: application/json` en cada petición y aplica el
timeout de la `Config` a conexión y lectura.

**Lanza** `TransportException` si cURL falla antes de obtener respuesta; el mensaje
incluye sólo el código y el texto de cURL, nunca credenciales.

### `Http\AuthenticatedHttpClient`

```php
public function __construct(
    HttpClientInterface $httpClient,
    TokenProviderInterface $tokenProvider,
    string $tokenHeaderName = Config::TOKEN_HEADER
)
```

Decorador que añade el JWT al header `token` y, ante un `401`, lo renueva y
**reintenta exactamente una vez**. Si el proveedor no sabe renovar
(`StaticTokenProvider`), devuelve el 401 original para que se convierta en
`AuthException`. Un header `token` explícito en las opciones tiene prioridad sobre
el proveedor.

```php
$authenticated = new AuthenticatedHttpClient($transport, $tokenProvider);

$authenticated->request('GET', '/rest-api/offices/');                        // con JWT
$authenticated->request('GET', '/ruta', ['authenticated' => false]);         // sin JWT
```

### `Http\ApiResponse`

Respuesta inmutable. `json()` es memoizado y tolerante: cuerpo vacío o JSON
inválido devuelven `null` en vez de lanzar.

| Método | Devuelve |
| --- | --- |
| `statusCode(): int` | Status HTTP |
| `headers(): array<string,string>` | Headers, con los nombres en minúsculas |
| `body(): string` | Cuerpo en crudo |
| `isSuccessful(): bool` | `true` para 2xx |
| `json(): mixed` | Cuerpo decodificado, o `null` |

---

## `Exception\*`

Jerarquía completa y accesores de diagnóstico en
[error-handling.md](error-handling.md). Resumen operativo:

```
RuntimeException
├── MetrocuadradoException          raíz del SDK
│   └── ApiException                respuesta HTTP no 2xx
│       ├── AuthException           401, 403 (y el 406 del emisor de tokens)
│       ├── NotFoundException       404
│       ├── ConflictException       409 — sin cupos de publicación
│       ├── ValidationException     422
│       └── RateLimitException      429
├── TransportException              red / cURL: no hubo respuesta
└── WebhookException                notificación de callback inválida
```

Los errores de validación **previos** al envío son `InvalidArgumentException`: no
son errores de API porque nunca llegaron a salir.

### `ApiException`

| Método | Devuelve | Para qué |
| --- | --- | --- |
| `statusCode(): ?int` | Status HTTP | Ramificar por código |
| `firstErrorMessage(): ?string` | Primer mensaje legible del JSON | Mostrar al usuario |
| `defaultCode(): ?string` | Código canónico de la API | Mapear a tus propios errores |
| `trackingId(): ?string` | Id de correlación de los headers | Reportar a soporte |
| `json(): mixed` | Cuerpo decodificado | Inspección completa |
| `response(): ?ApiResponse` | Respuesta cruda | Depuración |
| `ApiException::fromResponse(string $method, string $path, ApiResponse $response): self` | La subclase que toca | Construirla desde un transporte propio |

```php
use Metrocuadrado\Sdk\Exception\ApiException;
use Metrocuadrado\Sdk\Exception\ConflictException;
use Metrocuadrado\Sdk\Exception\TransportException;

try {
    $receipt = $client->realEstate()->publish($property);
} catch (\InvalidArgumentException $e) {
    // Payload incompleto: no se gastó ningún request.
    $logger->warning($e->getMessage());
} catch (ConflictException $e) {
    // 409: la inmobiliaria se quedó sin cupos de publicación.
    $logger->error('Sin cupos', ['tracking' => $e->trackingId()]);
} catch (ApiException $e) {
    $logger->error($e->firstErrorMessage() ?? $e->getMessage(), [
        'status' => $e->statusCode(),
        'code' => $e->defaultCode(),
        'tracking' => $e->trackingId(),
    ]);
} catch (TransportException $e) {
    // Ni siquiera hubo respuesta: timeout, DNS, TLS. Reintentable.
    $queue->retryLater($property);
}
```

Los mensajes de excepción **nunca** incluyen credenciales, tokens ni headers de
autenticación: sólo método, path, status y los primeros 500 caracteres del cuerpo.

---

## `Schema\*`

Validación local dirigida por la especificación OpenAPI oficial. Queda operativa en
cuanto el snapshot esté en `resources/openapi/`; mientras tanto, la validación
activa es la de campos obligatorios de `BaseApi::requireFields()`.

### `Schema\SchemaCatalog`

```php
public function __construct(?string $openApiFilePath = null)
```

Lee el snapshot versionado (`resources/openapi/metrocuadrado-*.json`). **Lanza**
`RuntimeException` si no existe, no se puede leer o no es JSON válido: el SDK nunca
asume un esquema.

| Método | Devuelve |
| --- | --- |
| `title(): string` · `version(): string` | Metadatos de `info` |
| `operations(): array` | Operaciones indexadas por `operationId` |
| `operation(string $operationId): ?array` | Una operación, o `null` |
| `schema(string $name): array` | Un schema de `components.schemas` |
| `itemSchema(string $name): array` | El schema del item, resolviendo arrays |
| `requiredFields(string $name): list<string>` | Requeridos de primer nivel |
| `enumValues(string $name, string $property): ?array` | Valores admitidos de una propiedad |

### `Schema\PayloadValidator`

```php
public function __construct(SchemaCatalog $catalog)
public function validate(array $items, string $schemaName, bool $strict = false): void
```

Valida una lista de payloads contra un schema **antes** de enviarlos. Con
`$strict = true` comprueba además tipos, enums y requeridos anidados. Todo fallo
lanza `InvalidArgumentException`.

```php
$validator = new PayloadValidator($client->schemaCatalog());
$validator->validate([$property], 'RealEstatePublishRequest', strict: true);
```

---

## `Api\BaseApi`

`Metrocuadrado\Sdk\Api\BaseApi` — clase abstracta de la que heredan todos los
módulos. Sus utilidades son `protected`: te sirven para **extender** el SDK con un
endpoint que aún no envuelve.

| Método | Para qué |
| --- | --- |
| `send(string $method, string $path, array $options = []): mixed` | Envía y convierte cualquier no 2xx en la `ApiException` que corresponda |
| `encodePath(string $value): string` | Escapa un segmento interpolado en la URL |
| `unwrapData(mixed $payload): mixed` | Desenvuelve `{"data": …}`, tolerando las respuestas peladas |
| `unwrapDataList(mixed $payload): array` | Igual, garantizando una lista |
| `normalizeBatchPayload(array $payload): array` | Acepta un objeto suelto o una lista, devuelve lista |
| `requireFields(array $payload, array $required, string $context): void` | Valida requeridos (con alias) antes de gastar el request |

```php
use Metrocuadrado\Sdk\Api\BaseApi;

final class LeadsApi extends BaseApi
{
    public function all(): array
    {
        return $this->unwrapDataList($this->send('GET', '/rest-api/leads/'));
    }

    public function create(array $lead): array
    {
        $this->requireFields($lead, ['email', ['name', 'fullName']], 'Lead creation');

        return (array) $this->unwrapData($this->send('POST', '/rest-api/leads/', ['json' => $lead]));
    }
}

// El transporte autenticado del cliente ya inyecta API key y JWT.
$leads = new LeadsApi($client->httpClient());
```

---

## Recetas completas

### Resolver la ubicación y publicar

```php
$catalogue = $client->catalogue();

$regionId = (int) $catalogue->regions()[0]['id'];
$cityId   = (int) $catalogue->cities($regionId)[0]['id'];

$match = $catalogue->searchNeighborhoods('carbonel', $cityId)[0] ?? null;
if ($match === null) {
    throw new RuntimeException('Barrio no encontrado en el catálogo.');
}

$receipt = $client->realEstate()->publish([
    'realEstateType' => (int) $catalogue->realEstateTypes()[0]['id'],
    'realEstateOffer' => (int) $catalogue->businessTypes()[0]['id'],
    'price' => 350_000_000,
    'city' => (string) $cityId,
    'neighborhood' => $match['name'],
    'neighborhoodId' => (int) $match['id'],
    'reference1' => 'REF-001',
    'images' => $imageUrls,
    'amenities' => $amenities,
    'responseUrl' => 'https://tu-dominio.com/api/metrocuadrado/callback',
]);
```

### Sincronizar bajas

```php
$publicadosEnMetrocuadrado = $client->realEstate()->published();
$activosEnTuSistema = $repo->activeReferences();

foreach ($publicadosEnMetrocuadrado as $property) {
    if (in_array($property['reference1'] ?? null, $activosEnTuSistema, true)) {
        continue;
    }

    $client->realEstate()->unpublish(
        (string) $property['id'],
        'https://tu-dominio.com/api/metrocuadrado/callback',
    );
}
```

### Recibir el callback

```php
// POST https://tu-dominio.com/api/metrocuadrado/callback
$payload = json_decode(file_get_contents('php://input'), true, flags: JSON_THROW_ON_ERROR);

$transactionId = $payload['transactionId'] ?? null;

// Contrasta siempre contra un transactionId que tú emitiste: la API no firma
// estas notificaciones (ver docs/webhooks.md).
$pending = $repo->findPendingByTransactionId($transactionId);
if ($pending === null) {
    http_response_code(404);
    return;
}

$repo->resolve($pending, $payload);
http_response_code(200);
```

---

## Ver también

- [autenticacion.md](autenticacion.md) — token, hosts, headers y renovación
- [api-reference.md](api-reference.md) — endpoints ↔ métodos y discrepancias de la doc oficial
- [listing-parameters.md](listing-parameters.md) — campos y amenities de publicación
- [task-polling.md](task-polling.md) — operaciones asíncronas
- [webhooks.md](webhooks.md) — el callback `responseUrl`
- [error-handling.md](error-handling.md) — jerarquía de excepciones

<p align="center">
  Mantenido por <a href="https://homlity.com">Homlity</a> ·
  <a href="https://homlity.com/desarrolladores/">homlity.com/desarrolladores</a>
</p>
