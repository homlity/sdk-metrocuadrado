<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests;

use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\MetrocuadradoClient;
use Metrocuadrado\Sdk\Schema\SchemaCatalog;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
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

    public function testSchemaCatalogIsInjectableAndCached(): void
    {
        $catalog = new SchemaCatalog(__DIR__ . '/fixtures/openapi-fixture.json');
        $client = new MetrocuadradoClient($this->config(), new FakeHttpClient(), $catalog);

        self::assertSame($catalog, $client->schemaCatalog());
        self::assertSame($catalog, $client->schemaCatalog());
    }
}
