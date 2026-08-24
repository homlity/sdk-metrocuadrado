<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Exception;

/**
 * Notificación de webhook inválida (cuerpo vacío, JSON inválido
 * o firma/token que no verifica).
 */
final class WebhookException extends \RuntimeException
{
}
