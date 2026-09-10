<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Api;

use Metrocuadrado\Sdk\Api\CatalogueApi;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Http\ApiResponse;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class CatalogueApiTest extends TestCase
{
    private function api(FakeHttpClient $http): CatalogueApi
    {
        return new CatalogueApi($http, Config::production('api-key'));
    }

    public function testRegionsUnwrapsData(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => [['id' => 1, 'name' => 'Amazonas']]]);

        $regions = $this->api($http)->regions();

        self::assertSame([['id' => 1, 'name' => 'Amazonas']], $regions);
        self::assertSame('GET', $http->calls()[0]['method']);
        self::assertSame('/rest-catalogue/regions/', $http->calls()[0]['path']);
        self::assertFalse($http->calls()[0]['options']['authenticated']);
    }

    public function testCitiesSendsTheRegionIdAsQuery(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => []]);

        $this->api($http)->cities(1);

        self::assertSame('/rest-catalogue/cities/', $http->calls()[0]['path']);
        self::assertSame(['regionId' => 1], $http->calls()[0]['options']['query']);
    }

    public function testZonesAndSectorsSendTheirParents(): void
    {
        $http = (new FakeHttpClient())
            ->pushJson(200, ['data' => []])
            ->pushJson(200, ['data' => []]);

        $api = $this->api($http);
        $api->zones(7);
        $api->sectors(9);

        self::assertSame('/rest-catalogue/zones/', $http->calls()[0]['path']);
        self::assertSame(['cityId' => 7], $http->calls()[0]['options']['query']);
        self::assertSame('/rest-catalogue/sectors/', $http->calls()[1]['path']);
        self::assertSame(['zoneId' => 9], $http->calls()[1]['options']['query']);
    }

    public function testNeighborhoodsComeBackWithoutTheDataEnvelope(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, [
            ['id' => 24646, 'name' => 'Chapinero Alto', 'cityId' => 1, 'sectorId' => null, 'status' => 'A'],
        ]);

        $neighborhoods = $this->api($http)->neighborhoodsByCity(1);

        self::assertCount(1, $neighborhoods);
        self::assertSame(24646, $neighborhoods[0]['id']);
        self::assertSame(['cityId' => 1], $http->calls()[0]['options']['query']);
    }

    public function testNeighborhoodsBySector(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, []);

        $this->api($http)->neighborhoodsBySector(22);

        self::assertSame(['sectorId' => 22], $http->calls()[0]['options']['query']);
    }

    public function testNeighborhoodByIdUsesAPathSegment(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['id' => 24744, 'name' => 'El Virrey']);

        $neighborhood = $this->api($http)->neighborhood(24744);

        self::assertSame('/rest-catalogue/neighborhoods/24744', $http->calls()[0]['path']);
        self::assertSame('El Virrey', $neighborhood['name']);
    }

    public function testAnEmptyBodyMeansTheNeighborhoodIsNotAvailable(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(200, [], ''));

        self::assertNull($this->api($http)->neighborhood(1));
    }

    public function testSearchNeighborhoodsRequiresTwoCharacters(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, []);

        $this->expectException(\InvalidArgumentException::class);

        $this->api($http)->searchNeighborhoods('L', 3);
    }

    public function testSearchNeighborhoodsSendsBothParameters(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, [['id' => 7244, 'name' => 'Laureles']]);

        $results = $this->api($http)->searchNeighborhoods('Laureles', 3);

        self::assertSame('/rest-catalogue/neighborhoods/search', $http->calls()[0]['path']);
        self::assertSame(['q' => 'Laureles', 'cityId' => 3], $http->calls()[0]['options']['query']);
        self::assertCount(1, $results);
    }

    public function testBusinessAndRealEstateTypes(): void
    {
        $http = (new FakeHttpClient())
            ->pushJson(200, ['data' => [['id' => 1, 'name' => 'Venta']]])
            ->pushJson(200, ['data' => [['id' => 1, 'name' => 'Apartamento']]]);

        $api = $this->api($http);

        self::assertSame([['id' => 1, 'name' => 'Venta']], $api->businessTypes());
        self::assertSame([['id' => 1, 'name' => 'Apartamento']], $api->realEstateTypes());
        self::assertSame('/rest-catalogue/businesstypes/', $http->calls()[0]['path']);
        self::assertSame('/rest-catalogue/realestatetypes/', $http->calls()[1]['path']);
    }

    public function testAmenitiesSendsTheRealEstateTypeParameter(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => []]);

        $this->api($http)->amenities(1);

        self::assertSame('/rest-catalogue/amenities/', $http->calls()[0]['path']);
        self::assertSame(['realEstateType' => 1], $http->calls()[0]['options']['query']);
    }

    public function testThePrefixCanBeOverridden(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => []]);
        $api = new CatalogueApi($http, '/custom/catalogue');

        $api->regions();

        self::assertSame('/custom/catalogue', $api->prefix());
        self::assertSame('/custom/catalogue/regions/', $http->calls()[0]['path']);
    }

    public function testTheConfigPrefixWins(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => []]);
        $config = new Config('k', Config::BASE_URL_PRODUCTION, cataloguePrefix: 'rest-catalogue');

        (new CatalogueApi($http, $config))->regions();

        self::assertSame('/rest-catalogue/regions/', $http->calls()[0]['path']);
    }
    public function testHtmlResponsesAreNotSilentlyReturnedAsEmptyCatalogues(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(200, ['content-type' => 'text/html'], '<html>Public website</html>'));
        $this->expectException(\Metrocuadrado\Sdk\Exception\ApiException::class);
        $this->expectExceptionMessage('Invalid catalogue response [GET /rest-catalogue/realestatetypes/]');
        $this->api($http)->realEstateTypes();
    }

    public function testTextLabelsFromBusinessTypesArePreserved(): void
    {
        $items = [['id' => 1, 'text' => 'Venta'], ['id' => 2, 'text' => 'Arriendo']];
        $http = (new FakeHttpClient())->pushJson(200, ['data' => $items]);
        self::assertSame($items, $this->api($http)->businessTypes());
    }

    public function testNullCatalogueDataIsRejected(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => null]);
        $this->expectException(\Metrocuadrado\Sdk\Exception\ApiException::class);
        $this->api($http)->regions();
    }

}
