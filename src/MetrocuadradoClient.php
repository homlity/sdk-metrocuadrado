<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk;

use Metrocuadrado\Sdk\Http\CurlHttpClient;
use Metrocuadrado\Sdk\Http\HttpClientInterface;
use Metrocuadrado\Sdk\Schema\SchemaCatalog;

/**
 * Fachada del SDK.
 *
 * Recibe la `Config` y, opcionalmente, un `HttpClientInterface` y un
 * `SchemaCatalog` inyectables: eso es lo que permite instanciar el cliente
 * en tests con un doble sin tocar la red ni nada privado.
 *
 * PENDIENTE (falta spec): un método por recurso real de Metrocuadrado
 * (`->listings()`, `->tasks()`, ...) con lazy initialization cacheada en una
 * propiedad nullable. No se declara ninguno todavía porque los recursos
 * reales que expone la API no están documentados públicamente.
 */
final class MetrocuadradoClient
{
    private readonly HttpClientInterface $httpClient;

    private ?SchemaCatalog $schemaCatalog;

    public function __construct(
        private readonly Config $config,
        ?HttpClientInterface $httpClient = null,
        ?SchemaCatalog $schemaCatalog = null
    ) {
        $this->httpClient = $httpClient ?? new CurlHttpClient($config);
        $this->schemaCatalog = $schemaCatalog;
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function httpClient(): HttpClientInterface
    {
        return $this->httpClient;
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
