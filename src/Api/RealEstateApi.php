<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Api;

use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Data\RealEstateStatus;
use Metrocuadrado\Sdk\Data\TransactionReceipt;

/**
 * Inmuebles. Todos los endpoints exigen API key + JWT.
 *
 * Publicar, actualizar y despublicar son **asíncronos**: devuelven un
 * `transactionId` y el resultado llega a la `responseUrl` del payload.
 */
final class RealEstateApi extends BaseApi
{
    private const PATH = Config::REST_API_PREFIX . '/realestate';

    /**
     * Campos obligatorios de la publicación, según la tabla oficial.
     *
     * @var list<string|list<string>>
     */
    private const PUBLISH_REQUIRED = [
        'realEstateType',
        'realEstateOffer',
        'price',
        'city',
        'images',
        'neighborhood',
        'reference1',
        'responseUrl',
        'amenities',
    ];

    /**
     * `GET /rest-api/realestate?status={P|U}`
     *
     * @return array<int, mixed>
     */
    public function listByStatus(RealEstateStatus|string $status): array
    {
        $value = $status instanceof RealEstateStatus
            ? $status->value
            : RealEstateStatus::from($status)->value;

        return $this->unwrapDataList($this->send('GET', self::PATH, ['query' => ['status' => $value]]));
    }

    /**
     * Inmuebles publicados (`status=P`).
     *
     * @return array<int, mixed>
     */
    public function published(): array
    {
        return $this->listByStatus(RealEstateStatus::Published);
    }

    /**
     * Inmuebles despublicados (`status=U`).
     *
     * @return array<int, mixed>
     */
    public function unpublished(): array
    {
        return $this->listByStatus(RealEstateStatus::Unpublished);
    }

    /**
     * `GET /rest-api/realestate/{propertyId}`
     */
    public function find(string|int $propertyId): mixed
    {
        if (\trim((string) $propertyId) === '') {
            throw new \InvalidArgumentException('Property id is required.');
        }

        return $this->unwrapData(
            $this->send('GET', self::PATH . '/' . $this->encodePath((string) $propertyId))
        );
    }

    /**
     * `POST /rest-api/realestate/publish`
     *
     * @param array<string, mixed> $property
     *
     * @throws \InvalidArgumentException Si falta algún campo obligatorio.
     */
    public function publish(array $property): TransactionReceipt
    {
        $this->requireFields($property, self::PUBLISH_REQUIRED, 'Real estate publication');

        return TransactionReceipt::fromApiPayload(
            $this->send('POST', self::PATH . '/publish', ['json' => $property])
        );
    }

    /**
     * `PUT /rest-api/realestate/update`
     *
     * No es una actualización parcial: hay que enviar el inmueble completo con
     * los valores finales. Las `images` reemplazan a las existentes.
     *
     * @param array<string, mixed> $property
     *
     * @throws \InvalidArgumentException Si falta algún campo obligatorio.
     */
    public function update(array $property): TransactionReceipt
    {
        $this->requireFields($property, self::PUBLISH_REQUIRED, 'Real estate update');

        return TransactionReceipt::fromApiPayload(
            $this->send('PUT', self::PATH . '/update', ['json' => $property])
        );
    }

    /**
     * `PATCH /rest-api/realestate/unpublish`
     *
     * El inmueble no se elimina: pasa a estado despublicado.
     *
     * @param array<string, mixed> $extra Campos adicionales del payload.
     */
    public function unpublish(string $realEstateId, string $responseUrl, array $extra = []): TransactionReceipt
    {
        if (\trim($realEstateId) === '') {
            throw new \InvalidArgumentException('Real estate id is required.');
        }

        if (\trim($responseUrl) === '') {
            throw new \InvalidArgumentException('Response URL is required.');
        }

        $payload = $extra + [
            'realEstateId' => $realEstateId,
            'responseUrl' => $responseUrl,
        ];

        return TransactionReceipt::fromApiPayload(
            $this->send('PATCH', self::PATH . '/unpublish', ['json' => $payload])
        );
    }
}
