<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests;

use Metrocuadrado\Sdk\Api\BaseApi;
use Metrocuadrado\Sdk\Exception\NotFoundException;
use Metrocuadrado\Sdk\Http\ApiResponse;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
use PHPUnit\Framework\TestCase;

/**
 * Sonda concreta para ejercitar los helpers protegidos de `BaseApi`.
 */
final class BaseApiProbe extends BaseApi
{
    public function call(string $method, string $path, array $options = []): mixed
    {
        return $this->send($method, $path, $options);
    }

    public function encode(string $value): string
    {
        return $this->encodePath($value);
    }

    /**
     * @param array<int|string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    public function normalize(array $payload): array
    {
        return $this->normalizeBatchPayload($payload);
    }

    public function unwrap(mixed $payload): mixed
    {
        return $this->unwrapData($payload);
    }

    /**
     * @return array<int, mixed>
     */
    public function unwrapList(mixed $payload): array
    {
        return $this->unwrapDataList($payload);
    }

    /**
     * @param array<string, mixed>      $payload
     * @param list<string|list<string>> $required
     */
    public function require(array $payload, array $required, string $context = 'Test'): void
    {
        $this->requireFields($payload, $required, $context);
    }
}

final class BaseApiTest extends TestCase
{
    public function testSendReturnsDecodedJson(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['id' => 1]);
        $api = new BaseApiProbe($http);

        self::assertSame(['id' => 1], $api->call('GET', '/things'));
    }

    public function testSendFallsBackToRawBodyWhenNotJson(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(200, [], 'plain-text'));
        $api = new BaseApiProbe($http);

        self::assertSame('plain-text', $api->call('GET', '/things'));
    }

    public function testSendThrowsMappedExceptionOnError(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(404, [], '{"message":"missing"}'));
        $api = new BaseApiProbe($http);

        try {
            $api->call('get', '/things/9');
            self::fail('Expected NotFoundException.');
        } catch (NotFoundException $exception) {
            self::assertSame(404, $exception->statusCode());
            self::assertSame('missing', $exception->firstErrorMessage());
            // El método se normaliza a mayúsculas en el mensaje.
            self::assertStringContainsString('GET /things/9', $exception->getMessage());
        }
    }

    public function testSendForwardsMethodPathAndOptions(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, []);
        $api = new BaseApiProbe($http);

        $api->call('POST', '/things', ['json' => ['a' => 1], 'query' => ['dryRun' => 'true']]);

        $call = $http->calls()[0];
        self::assertSame('POST', $call['method']);
        self::assertSame('/things', $call['path']);
        self::assertSame(['a' => 1], $call['options']['json']);
        self::assertSame(['dryRun' => 'true'], $call['options']['query']);
    }

    public function testEncodePathEscapesSegments(): void
    {
        $api = new BaseApiProbe(new FakeHttpClient());

        self::assertSame('a%2Fb', $api->encode('a/b'));
        self::assertSame('c%C3%B3digo%201', $api->encode('código 1'));
    }

    public function testNormalizeBatchPayload(): void
    {
        $api = new BaseApiProbe(new FakeHttpClient());

        self::assertSame([], $api->normalize([]));
        self::assertSame([['a' => 1]], $api->normalize(['a' => 1]));
        self::assertSame([['a' => 1], ['a' => 2]], $api->normalize([['a' => 1], ['a' => 2]]));
    }

    public function testUnwrapDataStripsTheEnvelope(): void
    {
        $api = new BaseApiProbe(new FakeHttpClient());

        self::assertSame([1, 2], $api->unwrap(['data' => [1, 2]]));
        self::assertSame(['id' => 1], $api->unwrap(['data' => ['id' => 1]]));
        // Barrios llega sin envoltorio: se devuelve tal cual.
        self::assertSame([['id' => 1]], $api->unwrap([['id' => 1]]));
        self::assertNull($api->unwrap(null));
    }

    public function testUnwrapDataListAlwaysReturnsAList(): void
    {
        $api = new BaseApiProbe(new FakeHttpClient());

        self::assertSame([1, 2], $api->unwrapList(['data' => [1, 2]]));
        self::assertSame([['id' => 1]], $api->unwrapList(['data' => ['id' => 1]]));
        self::assertSame([], $api->unwrapList('plain-text'));
        self::assertSame([], $api->unwrapList(['data' => null]));
    }

    public function testRequireFieldsAcceptsAliasesAndListsEveryMissingField(): void
    {
        $api = new BaseApiProbe(new FakeHttpClient());

        $api->require(['a' => 1, 'lastName' => 'x'], ['a', ['lastname', 'lastName']]);

        try {
            $api->require(['a' => 1, 'b' => null], ['a', 'b', ['c', 'cId']], 'Ctx');
            self::fail('Expected an InvalidArgumentException.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('Ctx: missing required field(s): b, c|cId.', $exception->getMessage());
        }
    }

    public function testRequireFieldsAcceptsFalsyButPresentValues(): void
    {
        $api = new BaseApiProbe(new FakeHttpClient());

        $api->require(['a' => 0, 'b' => '', 'c' => false], ['a', 'b', 'c']);

        $this->expectNotToPerformAssertions();
    }
}
