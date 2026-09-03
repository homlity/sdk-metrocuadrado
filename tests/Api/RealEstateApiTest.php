<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Api;

use Metrocuadrado\Sdk\Api\RealEstateApi;
use Metrocuadrado\Sdk\Data\RealEstateStatus;
use Metrocuadrado\Sdk\Exception\NotFoundException;
use Metrocuadrado\Sdk\Http\ApiResponse;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class RealEstateApiTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function validProperty(): array
    {
        return [
            'realEstateType' => 2,
            'realEstateOffer' => 1,
            'price' => '12000000',
            'city' => '5',
            'neighborhood' => 'Chapinero Alto',
            'neighborhoodId' => 24646,
            'reference1' => '9876543210',
            'images' => ['https://example.com/image1.jpg'],
            'amenities' => ['builtTime' => 'Entre 5 y 10 años', 'rooms' => '4'],
            'responseUrl' => 'https://example.com/api/callback',
        ];
    }

    public function testPublishedAndUnpublishedSendTheStatusQuery(): void
    {
        $http = (new FakeHttpClient())
            ->pushJson(200, ['data' => [['id' => 1]]])
            ->pushJson(200, ['data' => []]);

        $api = new RealEstateApi($http);

        self::assertSame([['id' => 1]], $api->published());
        self::assertSame([], $api->unpublished());
        self::assertSame('/rest-api/realestate', $http->calls()[0]['path']);
        self::assertSame(['status' => 'P'], $http->calls()[0]['options']['query']);
        self::assertSame(['status' => 'U'], $http->calls()[1]['options']['query']);
    }

    public function testListByStatusAcceptsTheRawLetter(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => []]);

        (new RealEstateApi($http))->listByStatus('U');

        self::assertSame(['status' => 'U'], $http->calls()[0]['options']['query']);
    }

    public function testListByStatusRejectsAnUnknownStatus(): void
    {
        $this->expectException(\ValueError::class);

        (new RealEstateApi(new FakeHttpClient()))->listByStatus('X');
    }

    public function testStatusEnumValues(): void
    {
        self::assertSame('P', RealEstateStatus::Published->value);
        self::assertSame('U', RealEstateStatus::Unpublished->value);
    }

    public function testFindEncodesThePropertyId(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => ['id' => '11222-M4137000']]);

        $property = (new RealEstateApi($http))->find('11222-M4137000');

        self::assertSame('/rest-api/realestate/11222-M4137000', $http->calls()[0]['path']);
        self::assertSame('11222-M4137000', $property['id']);
    }

    public function testFindRejectsAnEmptyId(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new RealEstateApi(new FakeHttpClient()))->find('  ');
    }

    public function testFindMapsA404(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(404, [], '{"error":"Inmueble no encontrado"}'));

        $this->expectException(NotFoundException::class);

        (new RealEstateApi($http))->find(12345);
    }

    public function testPublishPostsToThePublishPath(): void
    {
        $http = (new FakeHttpClient())->pushJson(201, [
            'data' => ['transactionId' => '2a0f2cd3', 'response' => 'Transacción de publicación recibida'],
        ]);

        $receipt = (new RealEstateApi($http))->publish($this->validProperty());

        self::assertSame('POST', $http->calls()[0]['method']);
        self::assertSame('/rest-api/realestate/publish', $http->calls()[0]['path']);
        self::assertSame('2a0f2cd3', $receipt->transactionId());
        self::assertSame($this->validProperty(), $http->calls()[0]['options']['json']);
    }

    public function testPublishValidatesRequiredFields(): void
    {
        $http = new FakeHttpClient();
        $property = $this->validProperty();
        unset($property['amenities'], $property['reference1']);

        try {
            (new RealEstateApi($http))->publish($property);
            self::fail('Expected an InvalidArgumentException.');
        } catch (\InvalidArgumentException $exception) {
            self::assertStringContainsString('reference1', $exception->getMessage());
            self::assertStringContainsString('amenities', $exception->getMessage());
        }

        self::assertSame(0, $http->callCount());
    }

    public function testUpdateUsesPut(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => ['transactionId' => 'abc']]);

        (new RealEstateApi($http))->update($this->validProperty() + ['realEstateId' => '11222-M1234567']);

        self::assertSame('PUT', $http->calls()[0]['method']);
        self::assertSame('/rest-api/realestate/update', $http->calls()[0]['path']);
    }

    public function testUnpublishPatchesWithTheDocumentedBody(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, [
            'data' => ['id' => 12345, 'status' => 'unpublished', 'message' => 'Inmueble despublicado exitosamente'],
        ]);

        $receipt = (new RealEstateApi($http))->unpublish('11222-M4137000', 'https://example.com/callback');

        self::assertSame('PATCH', $http->calls()[0]['method']);
        self::assertSame('/rest-api/realestate/unpublish', $http->calls()[0]['path']);
        self::assertSame([
            'realEstateId' => '11222-M4137000',
            'responseUrl' => 'https://example.com/callback',
        ], $http->calls()[0]['options']['json']);
        self::assertFalse($receipt->isAsynchronous());
        self::assertSame('unpublished', $receipt->raw()['status']);
        self::assertSame('Inmueble despublicado exitosamente', $receipt->message());
    }

    public function testUnpublishRejectsEmptyArguments(): void
    {
        $api = new RealEstateApi(new FakeHttpClient());

        $this->expectException(\InvalidArgumentException::class);

        $api->unpublish('', 'https://example.com/callback');
    }
}
