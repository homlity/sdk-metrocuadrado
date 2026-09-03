<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests\Data;

use Metrocuadrado\Sdk\Data\TransactionReceipt;
use PHPUnit\Framework\TestCase;

final class TransactionReceiptTest extends TestCase
{
    public function testReadsTheDataEnvelope(): void
    {
        $receipt = TransactionReceipt::fromApiPayload([
            'data' => ['transactionId' => 'abc-123', 'response' => 'Transacción recibida'],
        ]);

        self::assertSame('abc-123', $receipt->transactionId());
        self::assertSame('Transacción recibida', $receipt->message());
        self::assertTrue($receipt->isAsynchronous());
        self::assertSame(['transactionId' => 'abc-123', 'response' => 'Transacción recibida'], $receipt->raw());
    }

    public function testToleratesTheMisspelledResponseKey(): void
    {
        $receipt = TransactionReceipt::fromApiPayload([
            'data' => ['transactionId' => 'abc', 'response: ' => 'Transacción de creación agente recibida'],
        ]);

        self::assertSame('Transacción de creación agente recibida', $receipt->message());
    }

    public function testASynchronousResponseHasNoTransactionId(): void
    {
        $receipt = TransactionReceipt::fromApiPayload([
            'data' => ['id' => 12345, 'status' => 'unpublished', 'message' => 'Inmueble despublicado exitosamente'],
        ]);

        self::assertNull($receipt->transactionId());
        self::assertFalse($receipt->isAsynchronous());
        self::assertSame('Inmueble despublicado exitosamente', $receipt->message());
        self::assertSame(12345, $receipt->raw()['id']);
    }

    public function testAcceptsAPayloadWithoutTheEnvelope(): void
    {
        $receipt = TransactionReceipt::fromApiPayload(['transactionId' => 123]);

        self::assertSame('123', $receipt->transactionId());
    }

    public function testAPlainStringBodyBecomesTheMessage(): void
    {
        $receipt = TransactionReceipt::fromApiPayload('accepted');

        self::assertNull($receipt->transactionId());
        self::assertSame('accepted', $receipt->message());
        self::assertSame([], $receipt->raw());
    }
}
