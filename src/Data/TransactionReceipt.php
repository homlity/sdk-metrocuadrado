<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Data;

/**
 * Acuse de recibo de las operaciones asíncronas (publicar, actualizar y
 * despublicar inmuebles; crear y actualizar agentes).
 *
 * La API no procesa la operación en el acto: responde con un `transactionId`
 * y notifica el resultado en la `responseUrl` del payload. El estado también
 * puede consultarse con `TransactionsApi::find()`.
 */
final class TransactionReceipt
{
    /**
     * Claves bajo las que la API devuelve el mensaje. La documentación oficial
     * usa `response` al actualizar y `response: ` —con dos puntos y espacio—
     * al crear agentes.
     *
     * @var list<string>
     */
    private const MESSAGE_KEYS = ['response', 'response: ', 'message'];

    /**
     * @param array<string, mixed> $raw Cuerpo `data` tal como llegó.
     */
    public function __construct(
        private readonly ?string $transactionId,
        private readonly ?string $message = null,
        private readonly array $raw = []
    ) {
    }

    /**
     * @param mixed $payload Respuesta completa o su contenido de `data`.
     */
    public static function fromApiPayload(mixed $payload): self
    {
        $data = \is_array($payload) && \array_key_exists('data', $payload) ? $payload['data'] : $payload;

        if (!\is_array($data)) {
            return new self(null, \is_string($data) && $data !== '' ? $data : null);
        }

        $transactionId = $data['transactionId'] ?? null;

        $message = null;
        foreach (self::MESSAGE_KEYS as $key) {
            $value = $data[$key] ?? null;
            if (\is_string($value) && $value !== '') {
                $message = $value;
                break;
            }
        }

        return new self(
            \is_string($transactionId) || \is_int($transactionId) ? (string) $transactionId : null,
            $message,
            $data
        );
    }

    public function transactionId(): ?string
    {
        return $this->transactionId;
    }

    public function message(): ?string
    {
        return $this->message;
    }

    /**
     * Cuerpo `data` completo: las respuestas de despublicación, por ejemplo,
     * traen `id` y `status` en vez de `transactionId`.
     *
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }

    public function isAsynchronous(): bool
    {
        return $this->transactionId !== null;
    }
}
