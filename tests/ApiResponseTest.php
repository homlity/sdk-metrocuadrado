<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests;

use Metrocuadrado\Sdk\Http\ApiResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ApiResponseTest extends TestCase
{
    /**
     * @return list<array{int, bool}>
     */
    public static function successProvider(): array
    {
        return [
            [199, false],
            [200, true],
            [201, true],
            [299, true],
            [300, false],
            [404, false],
            [500, false],
        ];
    }

    #[DataProvider('successProvider')]
    public function testIsSuccessful(int $status, bool $expected): void
    {
        self::assertSame($expected, (new ApiResponse($status, [], ''))->isSuccessful());
    }

    public function testJsonDecodesObject(): void
    {
        $response = new ApiResponse(200, [], '{"id":7,"name":"casa"}');

        self::assertSame(['id' => 7, 'name' => 'casa'], $response->json());
    }

    public function testJsonIsTolerantAndNeverThrows(): void
    {
        self::assertNull((new ApiResponse(200, [], ''))->json());
        self::assertNull((new ApiResponse(200, [], '{invalid'))->json());
        self::assertNull((new ApiResponse(204, [], ''))->json());
    }

    public function testJsonIsMemoized(): void
    {
        $response = new ApiResponse(200, [], '{"a":1}');

        self::assertSame($response->json(), $response->json());
    }

    public function testHeadersAndBodyAreExposed(): void
    {
        $response = new ApiResponse(201, ['x-request-id' => 'abc'], 'raw');

        self::assertSame(['x-request-id' => 'abc'], $response->headers());
        self::assertSame('raw', $response->body());
        self::assertSame(201, $response->statusCode());
    }
}
