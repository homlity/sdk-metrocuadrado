<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests;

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
