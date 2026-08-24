<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Exception;

/**
 * Excepción raíz del SDK. Toda excepción originada por el SDK
 * hereda de esta clase (salvo las de transporte y webhook, que
 * extienden RuntimeException directamente por no ser errores de API).
 */
class MetrocuadradoException extends \RuntimeException
{
}
