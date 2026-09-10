<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Api;

use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Exception\ApiException;
use Metrocuadrado\Sdk\Http\HttpClientInterface;

/**
 * Catálogos: regiones, ciudades, zonas, sectores, barrios, tipos de negocio,
 * tipos de inmueble y características.
 *
 * Ninguno exige JWT: les basta la API key. Todas las respuestas vienen
 * envueltas en `{"data": [...]}` salvo las de barrios, que llegan peladas.
 */
final class CatalogueApi extends BaseApi
{
    private readonly string $prefix;

    public function __construct(HttpClientInterface $httpClient, Config|string|null $prefix = null)
    {
        parent::__construct($httpClient);

        $this->prefix = match (true) {
            $prefix instanceof Config => $prefix->cataloguePrefix(),
            \is_string($prefix) => '/' . \trim($prefix, '/'),
            default => Config::CATALOGUE_PREFIX,
        };
    }

    /**
     * `GET /rest-catalogue/regions/`
     *
     * @return array<int, mixed>
     */
    public function regions(): array
    {
        return $this->unwrapDataList($this->get('/regions/'));
    }

    /**
     * `GET /rest-catalogue/cities/?regionId={id}`
     *
     * @return array<int, mixed>
     */
    public function cities(int $regionId): array
    {
        return $this->unwrapDataList($this->get('/cities/', ['regionId' => $regionId]));
    }

    /**
     * `GET /rest-catalogue/zones/?cityId={id}`
     *
     * @return array<int, mixed>
     */
    public function zones(int $cityId): array
    {
        return $this->unwrapDataList($this->get('/zones/', ['cityId' => $cityId]));
    }

    /**
     * `GET /rest-catalogue/sectors/?zoneId={id}`
     *
     * @return array<int, mixed>
     */
    public function sectors(int $zoneId): array
    {
        return $this->unwrapDataList($this->get('/sectors/', ['zoneId' => $zoneId]));
    }

    /**
     * `GET /rest-catalogue/neighborhoods/?cityId={id}`
     *
     * @return array<int, mixed>
     */
    public function neighborhoodsByCity(int $cityId): array
    {
        return $this->unwrapDataList($this->get('/neighborhoods/', ['cityId' => $cityId]));
    }

    /**
     * `GET /rest-catalogue/neighborhoods/?sectorId={id}`
     *
     * @return array<int, mixed>
     */
    public function neighborhoodsBySector(int $sectorId): array
    {
        return $this->unwrapDataList($this->get('/neighborhoods/', ['sectorId' => $sectorId]));
    }

    /**
     * `GET /rest-catalogue/neighborhoods/{neighborhoodId}`
     *
     * El `id` devuelto es el `neighborhoodId` que espera la publicación de
     * inmuebles. La API responde 200 con cuerpo vacío cuando el barrio no
     * existe o no está activo, y en ese caso este método devuelve `null`.
     */
    public function neighborhood(int $neighborhoodId): mixed
    {
        $payload = $this->unwrapData($this->get('/neighborhoods/' . $neighborhoodId));

        return $payload === '' ? null : $payload;
    }

    /**
     * `GET /rest-catalogue/neighborhoods/search?q={texto}&cityId={id}`
     *
     * @param string $query Mínimo 2 caracteres, o la API responde 400.
     *
     * @return array<int, mixed>
     */
    public function searchNeighborhoods(string $query, int $cityId): array
    {
        if (\mb_strlen(\trim($query)) < 2) {
            throw new \InvalidArgumentException('Neighborhood search query must be at least 2 characters.');
        }

        return $this->unwrapDataList($this->get('/neighborhoods/search', [
            'q' => $query,
            'cityId' => $cityId,
        ]));
    }

    /**
     * `GET /rest-catalogue/businesstypes/` — tipos de negocio (`realEstateOffer`).
     *
     * @return array<int, mixed>
     */
    public function businessTypes(): array
    {
        return $this->unwrapDataList($this->get('/businesstypes/'));
    }

    /**
     * `GET /rest-catalogue/realestatetypes/` — tipos de inmueble (`realEstateType`).
     *
     * @return array<int, mixed>
     */
    public function realEstateTypes(): array
    {
        return $this->unwrapDataList($this->get('/realestatetypes/'));
    }

    /**
     * `GET /rest-catalogue/amenities/?realEstateType={id}`
     *
     * @return array<int, mixed>
     */
    public function amenities(int $realEstateTypeId): array
    {
        return $this->unwrapDataList($this->get('/amenities/', ['realEstateType' => $realEstateTypeId]));
    }

    public function prefix(): string
    {
        return $this->prefix;
    }

    /**
     * @param array<string, scalar|array<scalar>|null> $query
     */
    private function get(string $path, array $query = []): mixed
    {
        $payload = $this->send('GET', $this->prefix . $path, [
            'query' => $query,
            // Los catálogos sólo exigen API key: no se gasta un token en ellos.
            'authenticated' => false,
        ]);

        // Sólo la consulta de un barrio individual admite un cuerpo vacío.
        if ($payload === '' && \preg_match('~^/neighborhoods/\d+$~', $path)) {
            return $payload;
        }
        if (!\is_array($this->unwrapData($payload))) {
            throw new ApiException('Invalid catalogue response [GET ' . $this->prefix . $path . ']: expected JSON catalogue.');
        }

        return $payload;
    }
}
