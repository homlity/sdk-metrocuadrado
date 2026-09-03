<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Api;

use Metrocuadrado\Sdk\Api\AgentsApi;
use Metrocuadrado\Sdk\Exception\ConflictException;
use Metrocuadrado\Sdk\Http\ApiResponse;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class AgentsApiTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function validAgent(): array
    {
        return [
            'email' => 'usuario99@ejemplo.com',
            'name' => 'Lucía',
            'lastname' => 'Ramírez',
            'documentNumber' => '9876543210',
            'city' => 3,
            'branchOffice' => 78234,
            'integratorId' => 2,
            'responseUrl' => 'https://example.com/api/callback',
        ];
    }

    public function testAllUnwrapsData(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => [['id' => 1, 'name' => 'Agente Ejemplo']]]);

        $agents = (new AgentsApi($http))->all();

        self::assertSame([['id' => 1, 'name' => 'Agente Ejemplo']], $agents);
        self::assertSame('/rest-api/agents/', $http->calls()[0]['path']);
        self::assertArrayNotHasKey('authenticated', $http->calls()[0]['options']);
    }

    public function testCreateReturnsTheTransactionReceipt(): void
    {
        $http = (new FakeHttpClient())->pushJson(201, [
            'data' => [
                'transactionId' => '874e70d0-08f5-425a-a2ba-a0f67f63aad2',
                'response: ' => 'Transacción de creación agente recibida',
            ],
        ]);

        $receipt = (new AgentsApi($http))->create($this->validAgent());

        self::assertSame('874e70d0-08f5-425a-a2ba-a0f67f63aad2', $receipt->transactionId());
        self::assertSame('Transacción de creación agente recibida', $receipt->message());
        self::assertTrue($receipt->isAsynchronous());
        self::assertSame('POST', $http->calls()[0]['method']);
        self::assertSame('/rest-api/agents/', $http->calls()[0]['path']);
        self::assertSame($this->validAgent(), $http->calls()[0]['options']['json']);
    }

    public function testCreateValidatesRequiredFieldsBeforeSpendingARequest(): void
    {
        $http = new FakeHttpClient();
        $agent = $this->validAgent();
        unset($agent['email'], $agent['branchOffice']);

        try {
            (new AgentsApi($http))->create($agent);
            self::fail('Expected an InvalidArgumentException.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('email', $exception->getMessage());
            self::assertStringContainsString('branchOffice', $exception->getMessage());
        }

        self::assertSame(0, $http->callCount());
    }

    public function testCreateAcceptsTheLastNameAlias(): void
    {
        $http = (new FakeHttpClient())->pushJson(201, ['data' => ['transactionId' => 'abc']]);
        $agent = $this->validAgent();
        $agent['lastName'] = $agent['lastname'];
        unset($agent['lastname']);

        self::assertSame('abc', (new AgentsApi($http))->create($agent)->transactionId());
    }

    public function testUpdateInterpolatesTheAgentId(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, [
            'data' => ['transactionId' => '2a0f2cd3', 'response' => 'Transacción de actualizacion recibida'],
        ]);

        $receipt = (new AgentsApi($http))->update(12345, [
            'integratorId' => 9999,
            'name' => 'Laura',
            'lastname' => 'García',
            'email' => 'ejemplo@correo.com',
            'state' => 'A',
            'responseUrl' => 'https://ejemplo.com/',
        ]);

        self::assertSame('PUT', $http->calls()[0]['method']);
        self::assertSame('/rest-api/agents/12345', $http->calls()[0]['path']);
        self::assertSame('Transacción de actualizacion recibida', $receipt->message());
    }

    public function testUpdateValidatesRequiredFields(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/responseUrl/');

        (new AgentsApi(new FakeHttpClient()))->update(1, [
            'integratorId' => 1,
            'name' => 'Laura',
            'lastname' => 'García',
            'email' => 'a@b.test',
            'state' => 'A',
        ]);
    }

    public function testQuotaExhaustionSurfacesAsConflict(): void
    {
        $http = (new FakeHttpClient())->push(
            new ApiResponse(409, [], '{"error":"El usuario no tiene cupos suficiente para crear el agente"}')
        );

        $this->expectException(ConflictException::class);

        (new AgentsApi($http))->create($this->validAgent());
    }
}
