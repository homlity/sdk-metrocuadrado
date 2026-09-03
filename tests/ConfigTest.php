<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests;

use Metrocuadrado\Sdk\Auth\Credentials;
use Metrocuadrado\Sdk\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function testAccessorsAndTrailingSlashTrimming(): void
    {
        $config = new Config(
            apiKey: 'secret-key',
            baseUrl: 'https://example.test/api/v1/',
            authHeaderName: 'X-Example-Key',
            timeoutSeconds: 45
        );

        self::assertSame('secret-key', $config->apiKey());
        self::assertSame('https://example.test/api/v1', $config->baseUrl());
        self::assertSame(45, $config->timeoutSeconds());
        self::assertSame(['X-Example-Key' => 'secret-key'], $config->authHeaders());
    }

    public function testDefaultsToProductionHostsAndTheApiKeyHeader(): void
    {
        $config = new Config('secret-key');

        self::assertSame('https://www.metrocuadrado.com', $config->baseUrl());
        self::assertSame('https://third-party-apis.metrocuadrado.com', $config->authBaseUrl());
        self::assertSame(
            'https://third-party-apis.metrocuadrado.com/v1/api/core/oauth2/tokens',
            $config->tokenUrl()
        );
        self::assertSame(['x-api-key' => 'secret-key'], $config->authHeaders());
    }

    public function testDevelopmentFactoryPairsBothDevelopmentHosts(): void
    {
        $credentials = new Credentials('a@b.test', 'p', '900');
        $config = Config::development('secret-key', $credentials);

        self::assertSame('https://ptec-core-dev.metrocuadrado.com', $config->baseUrl());
        self::assertSame(
            'https://ptec-core-dev-third-party-apis.metrocuadrado.com/v1/api/core/oauth2/tokens',
            $config->tokenUrl()
        );
        self::assertSame($credentials, $config->credentials());
        self::assertTrue($config->hasCredentials());
    }

    public function testProductionFactoryWithoutCredentials(): void
    {
        $config = Config::production('secret-key');

        self::assertFalse($config->hasCredentials());
        self::assertNull($config->credentials());
        self::assertSame(Config::BASE_URL_PRODUCTION, $config->baseUrl());
    }

    public function testAuthBaseUrlCanBeOverridden(): void
    {
        $config = new Config('k', 'https://mock.test/api', authBaseUrl: 'https://tokens.mock.test/');

        self::assertSame('https://tokens.mock.test', $config->authBaseUrl());
        self::assertSame('https://tokens.mock.test/v1/api/core/oauth2/tokens', $config->tokenUrl());
    }

    public function testACustomBaseUrlFallsBackToTheProductionIssuer(): void
    {
        $config = new Config('k', 'https://mock.test/api');

        self::assertSame(Config::AUTH_BASE_URL_PRODUCTION, $config->authBaseUrl());
    }

    public function testBlankAuthBaseUrlIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Config('k', 'https://mock.test', authBaseUrl: '   ');
    }

    public function testDefaultTimeoutIsThirtySeconds(): void
    {
        $config = new Config('k', 'https://example.test', 'X-Key');

        self::assertSame(30, $config->timeoutSeconds());
    }

    /**
     * @return list<array{string, string, string, int}>
     */
    public static function invalidConfigProvider(): array
    {
        return [
            'api key vacía' => ['', 'https://example.test', 'X-Key', 30],
            'base url vacía' => ['k', '', 'X-Key', 30],
            'base url en blanco' => ['k', '   ', 'X-Key', 30],
            'header vacío' => ['k', 'https://example.test', '', 30],
            'timeout cero' => ['k', 'https://example.test', 'X-Key', 0],
            'timeout negativo' => ['k', 'https://example.test', 'X-Key', -1],
        ];
    }

    #[DataProvider('invalidConfigProvider')]
    public function testInvalidConfigThrows(string $apiKey, string $baseUrl, string $header, int $timeout): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Config($apiKey, $baseUrl, $header, $timeout);
    }
}
