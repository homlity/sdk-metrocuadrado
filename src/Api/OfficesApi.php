<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Api;

use Metrocuadrado\Sdk\Config;

/**
 * Sucursales. Exige API key + JWT.
 */
final class OfficesApi extends BaseApi
{
    private const PATH = Config::REST_API_PREFIX . '/offices';

    /**
     * `GET /rest-api/offices/`
     *
     * @return array<int, mixed>
     */
    public function all(): array
    {
        return $this->unwrapDataList($this->send('GET', self::PATH . '/'));
    }
}
