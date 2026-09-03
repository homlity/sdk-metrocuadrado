<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests;

use Metrocuadrado\Sdk\Api\AgentsApi;
use Metrocuadrado\Sdk\Api\CatalogueApi;
use Metrocuadrado\Sdk\Api\OfficesApi;
use Metrocuadrado\Sdk\Api\RealEstateApi;
use Metrocuadrado\Sdk\Api\TransactionsApi;
use Metrocuadrado\Sdk\Auth\AccessToken;
use Metrocuadrado\Sdk\Auth\Credentials;
use Metrocuadrado\Sdk\Auth\CredentialsTokenProvider;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Exception\AuthException;
use Metrocuadrado\Sdk\Http\AuthenticatedHttpClient;
use Metrocuadrado\Sdk\MetrocuadradoClient;
use Metrocuadrado\Sdk\Schema\SchemaCatalog;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
use Metrocuadrado\Sdk\Tests\Fake\FakeTokenProvider;
use PHPUnit\Framework\TestCase;

final class MetrocuadradoClientTest extends TestCase
{
    private function config(): Config
    {
        return new Config('secret', 'https://example.test/api', 'X-Example-Key');
    }

    public function testIsInstantiableWithAFakeHttpClient(): void
    {
        $http = new FakeHttpClient();
        $client = new MetrocuadradoClient($this->config(), $http);

        self::assertSame($http, $client->httpClient());
        self::assertSame('https://example.test/api', $client->config()->baseUrl());
    }

    public function testWithoutCredentialsTheHttpClientCarriesNoJwt(): void
    {
        $http = new FakeHttpClient();
        $client = new MetrocuadradoClient($this->config(), $http);

        self::assertSame($http, $client->httpClient());
        self::assertNull($client->tokenProvider());
    }

    public function testWithCredentialsTheHttpClientIsDecoratedAndCached(): void
    {
        $config = Config::production('api-key', new Credentials('a@b.test', 'p', '900'));
        $client = new MetrocuadradoClient($config, new FakeHttpClient());

        self::assertInstanceOf(AuthenticatedHttpClient::class, $client->httpClient());
        self::assertSame($client->httpClient(), $client->httpClient());
        self::assertInstanceOf(CredentialsTokenProvider::class, $client->tokenProvider());
    }

    public function testTransportStaysUndecorated(): void
    {
        $http = new FakeHttpClient();
        $config = Config::production('api-key', new Credentials('a@b.test', 'p', '900'));
        $client = new MetrocuadradoClient($config, $http);

        self::assertSame($http, $client->transport());
    }

    public function testTokenGoesThroughTheIssuer(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, [
            'data' => ['id_token' => 'jwt-value', 'token_type' => 'Bearer', 'expires_in' => 3600],
        ]);
        $config = Config::production('api-key', new Credentials('a@b.test', 'p', '900'));
        $client = new MetrocuadradoClient($config, $http);

        $token = $client->token();

        self::assertInstanceOf(AccessToken::class, $token);
        self::assertSame('jwt-value', $token->idToken());
        self::assertSame($config->tokenUrl(), $http->calls()[0]['path']);
    }

    public function testTokenFailsWithoutCredentials(): void
    {
        $client = new MetrocuadradoClient($this->config(), new FakeHttpClient());

        $this->expectException(AuthException::class);

        $client->token();
    }

    public function testAnInjectedTokenProviderWins(): void
    {
        $provider = new FakeTokenProvider(['injected']);
        $config = Config::production('api-key', new Credentials('a@b.test', 'p', '900'));
        $client = new MetrocuadradoClient($config, new FakeHttpClient(), null, $provider);

        self::assertSame($provider, $client->tokenProvider());
        self::assertSame('injected', $client->token()->idToken());
    }

    public function testAuthApiIsCached(): void
    {
        $client = new MetrocuadradoClient($this->config(), new FakeHttpClient());

        self::assertSame($client->auth(), $client->auth());
    }

    public function testResourceApisAreLazyAndCached(): void
    {
        $client = new MetrocuadradoClient($this->config(), new FakeHttpClient());

        self::assertInstanceOf(CatalogueApi::class, $client->catalogue());
        self::assertInstanceOf(AgentsApi::class, $client->agents());
        self::assertInstanceOf(OfficesApi::class, $client->offices());
        self::assertInstanceOf(RealEstateApi::class, $client->realEstate());
        self::assertInstanceOf(TransactionsApi::class, $client->transactions());

        self::assertSame($client->catalogue(), $client->catalogue());
        self::assertSame($client->agents(), $client->agents());
        self::assertSame($client->offices(), $client->offices());
        self::assertSame($client->realEstate(), $client->realEstate());
        self::assertSame($client->transactions(), $client->transactions());
    }

    public function testCatalogueUsesTheConfiguredPrefix(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => []]);
        $config = new Config('k', Config::BASE_URL_PRODUCTION, cataloguePrefix: '/rest-catalogue');

        (new MetrocuadradoClient($config, $http))->catalogue()->regions();

        self::assertSame('/rest-catalogue/regions/', $http->calls()[0]['path']);
    }

    public function testResourceCallsCarryTheJwtWhenCredentialsArePresent(): void
    {
        $http = (new FakeHttpClient())
            ->pushJson(200, ['data' => ['id_token' => 'jwt-value', 'expires_in' => 3600]])
            ->pushJson(200, ['data' => []]);

        $config = Config::production('api-key', new Credentials('a@b.test', 'p', '900'));
        $client = new MetrocuadradoClient($config, $http);

        $client->offices()->all();

        // Primera llamada: el emisor de tokens. Segunda: el recurso, ya con JWT.
        self::assertSame($config->tokenUrl(), $http->calls()[0]['path']);
        self::assertSame('/rest-api/offices/', $http->calls()[1]['path']);
        self::assertSame(['token' => 'jwt-value'], $http->calls()[1]['options']['headers']);
    }

    public function testCatalogueCallsSkipTheJwt(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => []]);
        $config = Config::production('api-key', new Credentials('a@b.test', 'p', '900'));

        (new MetrocuadradoClient($config, $http))->catalogue()->regions();

        // Un solo request: no se pidió token para un endpoint que no lo exige.
        self::assertSame(1, $http->callCount());
        self::assertArrayNotHasKey('headers', $http->calls()[0]['options']);
    }

    public function testSchemaCatalogIsInjectableAndCached(): void
    {
        $catalog = new SchemaCatalog(__DIR__ . '/fixtures/openapi-fixture.json');
        $client = new MetrocuadradoClient($this->config(), new FakeHttpClient(), $catalog);

        self::assertSame($catalog, $client->schemaCatalog());
        self::assertSame($catalog, $client->schemaCatalog());
    }
}
