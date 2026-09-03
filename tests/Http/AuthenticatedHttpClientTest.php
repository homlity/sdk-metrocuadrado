<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Http;

use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Http\ApiResponse;
use Metrocuadrado\Sdk\Http\AuthenticatedHttpClient;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
use Metrocuadrado\Sdk\Tests\Fake\FakeTokenProvider;
use PHPUnit\Framework\TestCase;

final class AuthenticatedHttpClientTest extends TestCase
{
    public function testInjectsTheJwtInTheTokenHeader(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => []]);
        $client = new AuthenticatedHttpClient($http, new FakeTokenProvider(['jwt-1']));

        $client->request('GET', '/rest-api/rest-catalogue/regions/');

        self::assertSame(['token' => 'jwt-1'], $http->calls()[0]['options']['headers']);
        self::assertSame('token', Config::TOKEN_HEADER);
    }

    public function testKeepsTheCallerHeaders(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, []);
        $client = new AuthenticatedHttpClient($http, new FakeTokenProvider(['jwt-1']));

        $client->request('POST', '/rest-api/realestate/publish', ['headers' => ['X-Trace' => 'abc']]);

        self::assertSame(
            ['X-Trace' => 'abc', 'token' => 'jwt-1'],
            $http->calls()[0]['options']['headers']
        );
    }

    public function testSkipsTheJwtWhenTheRequestIsNotAuthenticated(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, []);
        $client = new AuthenticatedHttpClient($http, new FakeTokenProvider(['jwt-1']));

        $client->request('POST', '/v1/api/core/oauth2/tokens', ['authenticated' => false, 'json' => ['a' => 1]]);

        $options = $http->calls()[0]['options'];
        self::assertArrayNotHasKey('headers', $options);
        self::assertArrayNotHasKey('authenticated', $options);
    }

    public function testAnExplicitTokenHeaderWins(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, []);
        $client = new AuthenticatedHttpClient($http, new FakeTokenProvider(['jwt-1']));

        $client->request('GET', '/rest-api/realestate/1', ['headers' => ['Token' => 'manual']]);

        self::assertSame(['Token' => 'manual'], $http->calls()[0]['options']['headers']);
    }

    public function testRefreshesAndRetriesOnceOn401(): void
    {
        $http = (new FakeHttpClient())
            ->push(new ApiResponse(401, [], '{"message":"expired"}'))
            ->pushJson(200, ['data' => ['id' => 1]]);

        $provider = new FakeTokenProvider(['jwt-1', 'jwt-2']);
        $client = new AuthenticatedHttpClient($http, $provider);

        $response = $client->request('GET', '/rest-api/realestate/1');

        self::assertSame(200, $response->statusCode());
        self::assertSame(1, $provider->refreshCount());
        self::assertSame(2, $http->callCount());
        self::assertSame(['token' => 'jwt-1'], $http->calls()[0]['options']['headers']);
        self::assertSame(['token' => 'jwt-2'], $http->calls()[1]['options']['headers']);
    }

    public function testDoesNotRetryTwice(): void
    {
        $http = (new FakeHttpClient())
            ->push(new ApiResponse(401, [], ''))
            ->push(new ApiResponse(401, [], ''));

        $client = new AuthenticatedHttpClient($http, new FakeTokenProvider(['jwt-1', 'jwt-2']));

        self::assertSame(401, $client->request('GET', '/rest-api/realestate/1')->statusCode());
        self::assertSame(2, $http->callCount());
    }

    public function testReturnsThe401WhenTheProviderCannotRefresh(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(401, [], ''));
        $client = new AuthenticatedHttpClient($http, new FakeTokenProvider(['jwt-1'], canRefresh: false));

        self::assertSame(401, $client->request('GET', '/rest-api/realestate/1')->statusCode());
        self::assertSame(1, $http->callCount());
    }
}
