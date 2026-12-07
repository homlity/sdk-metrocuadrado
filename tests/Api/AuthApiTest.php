<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Api;

use Metrocuadrado\Sdk\Api\AuthApi;
use Metrocuadrado\Sdk\Auth\Credentials;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Exception\ApiException;
use Metrocuadrado\Sdk\Exception\AuthException;
use Metrocuadrado\Sdk\Http\ApiResponse;
use Metrocuadrado\Sdk\Tests\Fake\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class AuthApiTest extends TestCase
{
    private function credentials(): Credentials
    {
        return new Credentials('agencia@example.test', 's3cret', '900123456');
    }

    public function testPostsTheDocumentedRequestAndReturnsTheToken(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, [
            'data' => [
                'id_token' => 'jwt-value',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ],
        ]);

        $api = new AuthApi($http, Config::production('api-key'));
        $token = $api->token($this->credentials());

        self::assertSame('jwt-value', $token->idToken());
        self::assertSame(3600, $token->expiresIn());

        $call = $http->calls()[0];
        self::assertSame('POST', $call['method']);
        self::assertSame(
            'https://third-party-apis.metrocuadrado.com/v1/api/core/oauth2/tokens',
            $call['path']
        );
        self::assertSame([
            'username' => 'agencia@example.test',
            'password' => 's3cret',
            'identification' => '900123456',
        ], $call['options']['json']);
        self::assertFalse($call['options']['authenticated']);
    }

    public function testUsesTheDevelopmentIssuerWhenConfigured(): void
    {
        $api = new AuthApi(new FakeHttpClient(), Config::development('api-key'));

        self::assertSame(
            'https://ptec-core-dev-third-party-apis.metrocuadrado.com/v1/api/core/oauth2/tokens',
            $api->tokenUrl()
        );
    }

    public function testAcceptsAnExplicitTokenUrl(): void
    {
        $api = new AuthApi(new FakeHttpClient(), 'https://mock.test/tokens');

        self::assertSame('https://mock.test/tokens', $api->tokenUrl());
    }

    public function testMapsA200RejectionToCredentialsRejectedException(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, [
            'responseCode' => 1000,
            'message' => 'Operation performed successfully',
            'data' => [
                'message' => 'Incorrect username or password provided. No active membership found.',
                'username' => 'agencia@example.test',
                'identification' => '900123456',
                'accountLocked' => false,
                'incorrectPassword' => true,
                'hasActiveMembership' => false,
            ],
        ]);
        $api = new AuthApi($http, Config::production('api-key'));

        try {
            $api->token($this->credentials());
            self::fail('Expected a CredentialsRejectedException.');
        } catch (\Metrocuadrado\Sdk\Exception\CredentialsRejectedException $exception) {
            self::assertInstanceOf(AuthException::class, $exception);
            self::assertSame('Incorrect username or password provided. No active membership found.', $exception->reason());
            self::assertTrue($exception->incorrectPassword());
            self::assertFalse($exception->hasActiveMembership());
            self::assertFalse($exception->accountLocked());
            self::assertStringContainsString('agencia@example.test', $exception->getMessage());
            self::assertStringNotContainsString('s3cret', $exception->getMessage());
        }
    }

    public function testMapsStatus406ToAnAuthException(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(406, [], '{"message":"invalid"}'));
        $api = new AuthApi($http, Config::production('api-key'));

        try {
            $api->token($this->credentials());
            self::fail('Expected an AuthException.');
        } catch (AuthException $exception) {
            self::assertSame(406, $exception->statusCode());
            self::assertStringContainsString('agencia@example.test', $exception->getMessage());
            self::assertStringNotContainsString('s3cret', $exception->getMessage());
        }
    }

    public function testPropagatesOtherApiErrors(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(500, [], 'boom'));
        $api = new AuthApi($http, Config::production('api-key'));

        $this->expectException(ApiException::class);

        $api->token($this->credentials());
    }

    public function testRejectsAResponseWithoutIdToken(): void
    {
        $http = (new FakeHttpClient())->pushJson(200, ['data' => ['token_type' => 'Bearer']]);
        $api = new AuthApi($http, Config::production('api-key'));

        $this->expectException(AuthException::class);
        $this->expectExceptionMessageMatches('/Unexpected token response/');

        $api->token($this->credentials());
    }

    public function testRejectsANonJsonBody(): void
    {
        $http = (new FakeHttpClient())->push(new ApiResponse(200, [], 'not-json'));
        $api = new AuthApi($http, Config::production('api-key'));

        $this->expectException(AuthException::class);
        $this->expectExceptionMessageMatches('/non-JSON/');

        $api->token($this->credentials());
    }
}
