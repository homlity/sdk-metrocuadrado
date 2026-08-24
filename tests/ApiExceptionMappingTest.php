<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests;

use Metrocuadrado\Sdk\Exception\ApiException;
use Metrocuadrado\Sdk\Exception\AuthException;
use Metrocuadrado\Sdk\Exception\ConflictException;
use Metrocuadrado\Sdk\Exception\MetrocuadradoException;
use Metrocuadrado\Sdk\Exception\NotFoundException;
use Metrocuadrado\Sdk\Exception\RateLimitException;
use Metrocuadrado\Sdk\Exception\ValidationException;
use Metrocuadrado\Sdk\Http\ApiResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ApiExceptionMappingTest extends TestCase
{
    /**
     * @return list<array{int, class-string<ApiException>}>
     */
    public static function statusProvider(): array
    {
        return [
            [400, ApiException::class],
            [401, AuthException::class],
            [403, AuthException::class],
            [404, NotFoundException::class],
            [409, ConflictException::class],
            [422, ValidationException::class],
            [429, RateLimitException::class],
            [500, ApiException::class],
            [503, ApiException::class],
        ];
    }

    #[DataProvider('statusProvider')]
    public function testStatusMapsToExceptionClass(int $status, string $expectedClass): void
    {
        $exception = ApiException::fromResponse('POST', '/things', new ApiResponse($status, [], '{}'));

        self::assertInstanceOf($expectedClass, $exception);
        self::assertInstanceOf(MetrocuadradoException::class, $exception);
        self::assertSame($status, $exception->statusCode());
    }

    public function testMessageIncludesMethodPathStatusAndTruncatedBody(): void
    {
        $body = \str_repeat('x', 900);
        $exception = ApiException::fromResponse('PATCH', '/things/7', new ApiResponse(500, [], $body));

        self::assertStringContainsString('PATCH', $exception->getMessage());
        self::assertStringContainsString('/things/7', $exception->getMessage());
        self::assertStringContainsString('status 500', $exception->getMessage());
        self::assertStringContainsString(\str_repeat('x', 500), $exception->getMessage());
        self::assertStringNotContainsString(\str_repeat('x', 501), $exception->getMessage());
    }

    /**
     * @return list<array{array<string, string>, string|null}>
     */
    public static function trackingHeaderProvider(): array
    {
        return [
            [['x-tracking-id' => 'trk-1'], 'trk-1'],
            [['x-request-id' => 'req-1'], 'req-1'],
            [['x-correlation-id' => 'cor-1'], 'cor-1'],
            [['x-tracking-id' => 'trk-1', 'x-request-id' => 'req-1'], 'trk-1'],
            [['x-tracking-id' => ''], null],
            [[], null],
        ];
    }

    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('trackingHeaderProvider')]
    public function testTrackingId(array $headers, ?string $expected): void
    {
        $exception = ApiException::fromResponse('GET', '/things', new ApiResponse(500, $headers, ''));

        self::assertSame($expected, $exception->trackingId());
    }

    /**
     * @return list<array{string, string|null}>
     */
    public static function defaultCodeProvider(): array
    {
        return [
            ['{"defaultCode":"MC-100"}', 'MC-100'],
            ['{"code":"MC-200"}', 'MC-200'],
            ['{"error_code":"MC-300"}', 'MC-300'],
            ['{"errorCode":"MC-400"}', 'MC-400'],
            ['{"code":500}', '500'],
            ['{"code":""}', null],
            ['no-json', null],
            ['', null],
        ];
    }

    #[DataProvider('defaultCodeProvider')]
    public function testDefaultCode(string $body, ?string $expected): void
    {
        $exception = ApiException::fromResponse('GET', '/things', new ApiResponse(500, [], $body));

        self::assertSame($expected, $exception->defaultCode());
    }

    /**
     * @return list<array{string, string|null}>
     */
    public static function firstErrorMessageProvider(): array
    {
        return [
            ['{"message":"boom"}', 'boom'],
            ['{"detail":"bad request"}', 'bad request'],
            ['{"errors":["first","second"]}', 'first'],
            ['{"errors":[{"message":"nested"}]}', 'nested'],
            ['{"errors":[{"detail":"nested detail"}]}', 'nested detail'],
            ['{"errors":[{"msg":"nested msg"}]}', 'nested msg'],
            ['{"errors":[]}', null],
            ['{"errors":[{"unknown":"x"}]}', null],
            ['{}', null],
            ['not json at all', null],
        ];
    }

    #[DataProvider('firstErrorMessageProvider')]
    public function testFirstErrorMessage(string $body, ?string $expected): void
    {
        $exception = ApiException::fromResponse('POST', '/things', new ApiResponse(422, [], $body));

        self::assertSame($expected, $exception->firstErrorMessage());
    }
}
