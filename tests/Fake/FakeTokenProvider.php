<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Fake;

use Metrocuadrado\Sdk\Auth\AccessToken;
use Metrocuadrado\Sdk\Auth\TokenProviderInterface;
use Metrocuadrado\Sdk\Exception\AuthException;

/**
 * Proveedor de tokens de test: entrega los JWT encolados y cuenta las
 * renovaciones. Si `$canRefresh` es falso, `refresh()` falla como lo haría
 * `StaticTokenProvider`.
 */
final class FakeTokenProvider implements TokenProviderInterface
{
    private int $refreshCount = 0;

    /**
     * @param list<string> $tokens
     */
    public function __construct(
        private array $tokens = ['token-1'],
        private readonly bool $canRefresh = true
    ) {
    }

    public function token(): AccessToken
    {
        return new AccessToken($this->tokens[0] ?? 'token-1');
    }

    public function refresh(): AccessToken
    {
        if (!$this->canRefresh) {
            throw new AuthException('Cannot refresh.');
        }

        ++$this->refreshCount;

        if (\count($this->tokens) > 1) {
            \array_shift($this->tokens);
        }

        return $this->token();
    }

    public function refreshCount(): int
    {
        return $this->refreshCount;
    }
}
