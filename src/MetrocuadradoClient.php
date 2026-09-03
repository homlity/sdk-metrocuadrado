<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk;

use Metrocuadrado\Sdk\Api\AgentsApi;
use Metrocuadrado\Sdk\Api\AuthApi;
use Metrocuadrado\Sdk\Api\CatalogueApi;
use Metrocuadrado\Sdk\Api\OfficesApi;
use Metrocuadrado\Sdk\Api\RealEstateApi;
use Metrocuadrado\Sdk\Api\TransactionsApi;
use Metrocuadrado\Sdk\Auth\AccessToken;
use Metrocuadrado\Sdk\Auth\CredentialsTokenProvider;
use Metrocuadrado\Sdk\Auth\TokenProviderInterface;
use Metrocuadrado\Sdk\Exception\AuthException;
use Metrocuadrado\Sdk\Http\AuthenticatedHttpClient;
use Metrocuadrado\Sdk\Http\CurlHttpClient;
use Metrocuadrado\Sdk\Http\HttpClientInterface;
use Metrocuadrado\Sdk\Schema\SchemaCatalog;

/**
 * Fachada del SDK.
 *
 * Recibe la `Config` y, opcionalmente, un `HttpClientInterface`, un
 * `SchemaCatalog` y un `TokenProviderInterface` inyectables: eso es lo que
 * permite instanciar el cliente en tests con dobles sin tocar la red ni nada
 * privado.
 *
 * Si la `Config` trae `Credentials`, el cliente monta por su cuenta el
 * proveedor de tokens y `httpClient()` devuelve el transporte ya autenticado
 * (JWT en el header `token`, renovado al caducar).
 *
 * Un método por recurso, con inicialización perezosa cacheada:
 * `catalogue()`, `agents()`, `offices()`, `realEstate()` y `transactions()`.
 */
final class MetrocuadradoClient
{
    /** Transporte sin decorar: lo usa el propio emisor de tokens. */
    private readonly HttpClientInterface $transport;

    private ?HttpClientInterface $authenticatedHttpClient = null;

    private ?TokenProviderInterface $tokenProvider;

    private ?AuthApi $authApi = null;

    private ?CatalogueApi $catalogueApi = null;

    private ?AgentsApi $agentsApi = null;

    private ?OfficesApi $officesApi = null;

    private ?RealEstateApi $realEstateApi = null;

    private ?TransactionsApi $transactionsApi = null;

    private ?SchemaCatalog $schemaCatalog;

    public function __construct(
        private readonly Config $config,
        ?HttpClientInterface $httpClient = null,
        ?SchemaCatalog $schemaCatalog = null,
        ?TokenProviderInterface $tokenProvider = null
    ) {
        $this->transport = $httpClient ?? new CurlHttpClient($config);
        $this->schemaCatalog = $schemaCatalog;

        $credentials = $config->credentials();
        $this->tokenProvider = $tokenProvider
            ?? ($credentials !== null ? new CredentialsTokenProvider($this->auth(), $credentials) : null);
    }

    public function config(): Config
    {
        return $this->config;
    }

    /**
     * Transporte con el que llamar a los endpoints de recurso: lleva el JWT
     * cuando hay proveedor de tokens configurado.
     */
    public function httpClient(): HttpClientInterface
    {
        if ($this->tokenProvider === null) {
            return $this->transport;
        }

        return $this->authenticatedHttpClient ??= new AuthenticatedHttpClient(
            $this->transport,
            $this->tokenProvider
        );
    }

    /**
     * Transporte sin autenticación JWT (sólo API key).
     */
    public function transport(): HttpClientInterface
    {
        return $this->transport;
    }

    public function auth(): AuthApi
    {
        return $this->authApi ??= new AuthApi($this->transport, $this->config);
    }

    /**
     * Catálogos. No exigen JWT: funcionan con sólo la API key.
     */
    public function catalogue(): CatalogueApi
    {
        return $this->catalogueApi ??= new CatalogueApi($this->httpClient(), $this->config);
    }

    public function agents(): AgentsApi
    {
        return $this->agentsApi ??= new AgentsApi($this->httpClient());
    }

    public function offices(): OfficesApi
    {
        return $this->officesApi ??= new OfficesApi($this->httpClient());
    }

    public function realEstate(): RealEstateApi
    {
        return $this->realEstateApi ??= new RealEstateApi($this->httpClient());
    }

    public function transactions(): TransactionsApi
    {
        return $this->transactionsApi ??= new TransactionsApi($this->httpClient());
    }

    public function tokenProvider(): ?TokenProviderInterface
    {
        return $this->tokenProvider;
    }

    /**
     * Token vigente, obtenido o renovado según haga falta.
     *
     * @throws AuthException Si la `Config` no trae credenciales.
     */
    public function token(): AccessToken
    {
        if ($this->tokenProvider === null) {
            throw new AuthException(
                'No token provider configured: pass Credentials to Config or inject a TokenProviderInterface.'
            );
        }

        return $this->tokenProvider->token();
    }

    /**
     * El catálogo se construye de forma perezosa: así el cliente es
     * instanciable aunque el snapshot del OpenAPI aún no esté presente.
     */
    public function schemaCatalog(): SchemaCatalog
    {
        return $this->schemaCatalog ??= new SchemaCatalog();
    }
}
