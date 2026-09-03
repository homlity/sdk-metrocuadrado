<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Auth;

use Metrocuadrado\Sdk\Auth\Credentials;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CredentialsTest extends TestCase
{
    public function testSerializesTheDocumentedBody(): void
    {
        $credentials = new Credentials('agencia@example.test', 's3cret', '900123456');

        self::assertSame([
            'username' => 'agencia@example.test',
            'password' => 's3cret',
            'identification' => '900123456',
        ], $credentials->toArray());
        self::assertSame('agencia@example.test', $credentials->username());
        self::assertSame('900123456', $credentials->identification());
    }

    public function testDebugInfoRedactsThePassword(): void
    {
        $debug = (new Credentials('a@b.test', 's3cret', '900'))->__debugInfo();

        self::assertSame('***', $debug['password']);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function invalidCredentialsProvider(): array
    {
        return [
            'username vacío' => ['', 'p', '900'],
            'username en blanco' => ['   ', 'p', '900'],
            'password vacía' => ['a@b.test', '', '900'],
            'identificación vacía' => ['a@b.test', 'p', ''],
            'identificación en blanco' => ['a@b.test', 'p', '  '],
        ];
    }

    #[DataProvider('invalidCredentialsProvider')]
    public function testRejectsIncompleteCredentials(string $username, string $password, string $identification): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Credentials($username, $password, $identification);
    }
}
