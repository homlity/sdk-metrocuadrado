<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Api;

use Metrocuadrado\Sdk\Api\OfficesApi;
use Metrocuadrado\Sdk\Api\TransactionsApi;
use Metrocuadrado\Sdk\Exception\NotFoundException;
use Metrocuadrado\Sdk\Http\ApiResponse;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class OfficesAndTransactionsApiTest extends TestCase
{
    public function testOfficesUnwrapsData(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, [
            'data' => [['id' => 1, 'name' => 'Sucursal Centro', 'status' => 'active']],
        ]);

        $offices = (new OfficesApi($http))->all();

        self::assertSame('/rest-api/offices/', $http->calls()[0]['path']);
        self::assertSame('Sucursal Centro', $offices[0]['name']);
    }

    public function testTransactionIsFetchedById(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => ['id' => 12345, 'status' => 'completed']]);

        $transaction = (new TransactionsApi($http))->find('2a0f2cd3-e6ad-4980-8f2a-bbc9047c8629');

        self::assertSame(
            '/rest-api/transactions/2a0f2cd3-e6ad-4980-8f2a-bbc9047c8629',
            $http->calls()[0]['path']
        );
        self::assertSame('completed', $transaction['status']);
    }

    public function testTransactionIdIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new TransactionsApi(new FakeHttpClient()))->find('   ');
    }

    public function testMissingTransactionMapsTo404(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(404, [], '{"error":"Transacción no encontrada"}'));

        $this->expectException(NotFoundException::class);

        (new TransactionsApi($http))->find('unknown');
    }
}
