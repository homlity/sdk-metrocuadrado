<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Data;

/**
 * Valores del parámetro `status` de `GET /rest-api/realestate`.
 */
enum RealEstateStatus: string
{
    case Published = 'P';
    case Unpublished = 'U';
}
