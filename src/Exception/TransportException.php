<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Exception;

/**
 * Fallo de red o de cURL antes de obtener una respuesta HTTP.
 * No es un error de la API, por eso no hereda de ApiException.
 */
final class TransportException extends \RuntimeException
{
}
