<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Auth;

use Metrocuadrado\Sdk\Api\AuthApi;
use Metrocuadrado\Sdk\Auth\AccessToken;
use Metrocuadrado\Sdk\Auth\Credentials;
use Metrocuadrado\Sdk\Auth\CredentialsTokenProvider;
use Metrocuadrado\Sdk\Auth\StaticTokenProvider;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Exception\AuthException;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class CredentialsTokenProviderTest extends TestCase
{
    private function provider(FakeHttpClient $http, int $leeway = 60): CredentialsTokenProvider
    {
        return new CredentialsTokenProvider(
            new AuthApi($http, Config::production('api-key')),
            new Credentials('agencia@example.test', 's3cret', '900123456'),
            $leeway
        );
    }

    private function tokenBody(string $idToken, int $expiresIn = 3600): array
    {
        return ['data' => ['id_token' => $idToken, 'token_type' => 'Bearer', 'expires_in' => $expiresIn]];
    }

    public function testFetchesOnceAndReusesTheCachedToken(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, $this->tokenBody('first'));
        $provider = $this->provider($http);

        self::assertSame('first', $provider->token()->idToken());
        self::assertSame('first', $provider->token()->idToken());
        self::assertSame(1, $http->callCount());
    }

    public function testRefreshesWhenTheCachedTokenIsAboutToExpire(): void
    {
        $http = (new FakeHttpClient())
            ->pushJson(200, $this->tokenBody('short-lived', 30))
            ->pushJson(200, $this->tokenBody('renewed'));

        $provider = $this->provider($http);

        self::assertSame('short-lived', $provider->token()->idToken());
        // 30s de vida con 60s de margen: el siguiente acceso ya lo considera caducado.
        self::assertSame('renewed', $provider->token()->idToken());
        self::assertSame(2, $http->callCount());
    }

    public function testRefreshAlwaysHitsTheApi(): void
    {
        $http = (new FakeHttpClient())
            ->pushJson(200, $this->tokenBody('first'))
            ->pushJson(200, $this->tokenBody('second'));

        $provider = $this->provider($http);

        self::assertSame('first', $provider->token()->idToken());
        self::assertSame('second', $provider->refresh()->idToken());
        self::assertSame('second', $provider->token()->idToken());
        self::assertSame(2, $http->callCount());
    }

    public function testForgetDropsTheCache(): void
    {
        $http = (new FakeHttpClient())
            ->pushJson(200, $this->tokenBody('first'))
            ->pushJson(200, $this->tokenBody('second'));

        $provider = $this->provider($http);
        $provider->token();

        self::assertInstanceOf(AccessToken::class, $provider->cachedToken());

        $provider->forget();

        self::assertNull($provider->cachedToken());
        self::assertSame('second', $provider->token()->idToken());
    }

    public function testRejectsANegativeLeeway(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->provider(new FakeHttpClient(), -1);
    }

    public function testStaticProviderReturnsTheGivenTokenAndCannotRefresh(): void
    {
        $provider = new StaticTokenProvider('preexisting-jwt');

        self::assertSame('preexisting-jwt', $provider->token()->idToken());

        $this->expectException(AuthException::class);

        $provider->refresh();
    }
}
