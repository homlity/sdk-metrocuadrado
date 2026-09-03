<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Api;

use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Data\TransactionReceipt;

/**
 * Agentes inmobiliarios. Todos los endpoints exigen API key + JWT.
 *
 * Crear y actualizar son **asíncronos**: devuelven un `transactionId` y el
 * resultado llega a la `responseUrl` del payload.
 */
final class AgentsApi extends BaseApi
{
    private const PATH = Config::REST_API_PREFIX . '/agents';

    /**
     * Campos obligatorios de la creación.
     *
     * Se exige el subconjunto en el que la tabla y el ejemplo oficiales
     * coinciden: la tabla marca además `integratorId` como obligatorio, pero
     * el ejemplo `curl` de la propia documentación no lo envía.
     *
     * @var list<string|list<string>>
     */
    private const CREATE_REQUIRED = [
        'email',
        'name',
        ['lastname', 'lastName'],
        'documentNumber',
        ['city', 'cityId'],
        'branchOffice',
    ];

    /**
     * Campos obligatorios de la actualización.
     *
     * Se exige el subconjunto en el que la tabla y el ejemplo oficiales
     * coinciden: la tabla lista además `companyId` y `document`, que el
     * ejemplo de la propia documentación no envía.
     *
     * @var list<string|list<string>>
     */
    private const UPDATE_REQUIRED = [
        'integratorId',
        'email',
        'name',
        ['lastname', 'lastName'],
        'state',
        'responseUrl',
    ];

    /**
     * `GET /rest-api/agents/`
     *
     * @return array<int, mixed>
     */
    public function all(): array
    {
        return $this->unwrapDataList($this->send('GET', self::PATH . '/'));
    }

    /**
     * `POST /rest-api/agents/`
     *
     * @param array<string, mixed> $agent
     *
     * @throws \InvalidArgumentException Si falta algún campo obligatorio.
     */
    public function create(array $agent): TransactionReceipt
    {
        $this->requireFields($agent, self::CREATE_REQUIRED, 'Agent creation');

        return TransactionReceipt::fromApiPayload(
            $this->send('POST', self::PATH . '/', ['json' => $agent])
        );
    }

    /**
     * `PUT /rest-api/agents/{agentId}`
     *
     * @param array<string, mixed> $agent
     *
     * @throws \InvalidArgumentException Si falta algún campo obligatorio.
     */
    public function update(string|int $agentId, array $agent): TransactionReceipt
    {
        $this->requireFields($agent, self::UPDATE_REQUIRED, 'Agent update');

        return TransactionReceipt::fromApiPayload(
            $this->send('PUT', self::PATH . '/' . $this->encodePath((string) $agentId), ['json' => $agent])
        );
    }
}
