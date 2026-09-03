<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Api;

use Metrocuadrado\Sdk\Config;

/**
 * Consulta de las transacciones que devuelven las operaciones asíncronas.
 * Exige API key + JWT.
 */
final class TransactionsApi extends BaseApi
{
    private const PATH = Config::REST_API_PREFIX . '/transactions';

    /**
     * `GET /rest-api/transactions/{transactionId}`
     *
     * @param string $transactionId El `transactionId` del `TransactionReceipt`
     *                              devuelto por publicar/actualizar/despublicar
     *                              un inmueble o crear/actualizar un agente.
     */
    public function find(string $transactionId): mixed
    {
        if (\trim($transactionId) === '') {
            throw new \InvalidArgumentException('Transaction id is required.');
        }

        return $this->unwrapData(
            $this->send('GET', self::PATH . '/' . $this->encodePath($transactionId))
        );
    }
}
