<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Auth;

use Metrocuadrado\Sdk\Auth\AccessToken;
use PHPUnit\Framework\TestCase;

final class AccessTokenTest extends TestCase
{
    public function testBuildsFromTheDocumentedEnvelope(): void
    {
        $token = AccessToken::fromApiPayload([
            'data' => [
                'id_token' => 'eyJhbGciOiJIUzI1NiJ9.payload.sig',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ],
        ], issuedAt: 1_000);

        self::assertSame('eyJhbGciOiJIUzI1NiJ9.payload.sig', $token->idToken());
        self::assertSame('Bearer', $token->tokenType());
        self::assertSame(3600, $token->expiresIn());
        self::assertSame(1_000, $token->issuedAt());
        self::assertSame(4_600, $token->expiresAt());
    }

    public function testAcceptsThePayloadWithoutTheDataEnvelope(): void
    {
        $token = AccessToken::fromApiPayload(['id_token' => 'abc'], issuedAt: 0);

        self::assertSame('abc', $token->idToken());
        self::assertSame('Bearer', $token->tokenType());
        self::assertSame(AccessToken::DEFAULT_EXPIRES_IN, $token->expiresIn());
    }

    public function testExpiresInAcceptsNumericStrings(): void
    {
        $token = AccessToken::fromApiPayload(['id_token' => 'abc', 'expires_in' => '900'], issuedAt: 0);

        self::assertSame(900, $token->expiresIn());
    }

    public function testIsExpiredHonoursTheLeeway(): void
    {
        $token = new AccessToken('abc', 'Bearer', 3600, issuedAt: 0);

        self::assertFalse($token->isExpired(leewaySeconds: 60, now: 3_000));
        self::assertTrue($token->isExpired(leewaySeconds: 60, now: 3_540));
        self::assertTrue($token->isExpired(leewaySeconds: 0, now: 3_600));
        self::assertFalse($token->isExpired(leewaySeconds: 0, now: 3_599));
    }

    public function testCastsToTheRawJwt(): void
    {
        self::assertSame('abc', (string) new AccessToken('abc'));
    }

    public function testDebugInfoRedactsTheJwt(): void
    {
        $debug = (new AccessToken('0123456789abcdef'))->__debugInfo();

        self::assertSame('01234567…', $debug['idToken']);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidPayloadProvider(): array
    {
        return [
            'sin id_token' => [['data' => ['token_type' => 'Bearer']]],
            'id_token vacío' => [['data' => ['id_token' => '']]],
            'id_token no string' => [['data' => ['id_token' => 123]]],
            'data no es objeto' => [['data' => 'nope']],
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidPayloadProvider')]
    public function testRejectsMalformedPayloads(array $payload): void
    {
        $this->expectException(\InvalidArgumentException::class);

        AccessToken::fromApiPayload($payload);
    }

    public function testRejectsAnEmptyToken(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AccessToken('   ');
    }
}
