<?php

/**
 * Flujo completo: catálogos → publicación → seguimiento de la transacción.
 *
 * Uso:
 *   METROCUADRADO_API_KEY=... METROCUADRADO_USERNAME=... \
 *   METROCUADRADO_PASSWORD=... METROCUADRADO_IDENTIFICATION=... \
 *   php examples/publicar-inmueble.php
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Metrocuadrado\Sdk\Auth\Credentials;
use Metrocuadrado\Sdk\Config;
use Metrocuadrado\Sdk\Exception\ApiException;
use Metrocuadrado\Sdk\MetrocuadradoClient;

$config = Config::development(
    apiKey: (string) \getenv('METROCUADRADO_API_KEY'),
    credentials: new Credentials(
        username: (string) \getenv('METROCUADRADO_USERNAME'),
        password: (string) \getenv('METROCUADRADO_PASSWORD'),
        identification: (string) \getenv('METROCUADRADO_IDENTIFICATION'),
    ),
);

$client = new MetrocuadradoClient($config);

try {
    // 1. Catálogos: sólo necesitan la API key, no gastan token.
    $regions = $client->catalogue()->regions();
    $cities = $client->catalogue()->cities((int) $regions[0]['id']);
    $cityId = (int) $cities[0]['id'];

    // El neighborhoodId debe salir del catálogo: si no existe, la publicación
    // se rechaza de forma asíncrona con un 400 en la responseUrl.
    $neighborhoods = $client->catalogue()->neighborhoodsByCity($cityId);
    $neighborhood = $neighborhoods[0] ?? null;

    $realEstateTypes = $client->catalogue()->realEstateTypes();
    $businessTypes = $client->catalogue()->businessTypes();

    // 2. Publicación. `amenities` depende del tipo de inmueble: los campos
    //    obligatorios de cada tipo están en el catálogo de características.
    $receipt = $client->realEstate()->publish([
        'realEstateType' => (int) $realEstateTypes[0]['id'],
        'realEstateOffer' => (int) $businessTypes[0]['id'],
        'price' => 350000000,
        'city' => (string) $cityId,
        'neighborhood' => $neighborhood['name'] ?? 'JOSE MARIA CARBONEL',
        'neighborhoodId' => $neighborhood['id'] ?? null,
        'address' => 'TV 77 I 71 A 63 SUR',
        'stratum' => 3,
        'reference1' => 'REF-001',
        'images' => [
            'https://example.com/image1.jpg',
            'https://example.com/image2.jpg',
            'https://example.com/image3.jpg',
        ],
        'comments' => 'Apartamento amplio, bien iluminado, zona residencial.',
        'amenities' => [
            'builtTime' => 'Entre 5 y 10 años',
            'rooms' => 3,
            'bathrooms' => 2,
            'garages' => 1,
            'builtArea' => 90,
            'area' => 85,
        ],
        'responseUrl' => 'https://example.com/api/callback',
    ]);

    \printf("Transacción: %s\n", $receipt->transactionId() ?? '(síncrona)');
    \printf("Respuesta:   %s\n", $receipt->message() ?? '-');

    // 3. Seguimiento. El resultado definitivo llega a la responseUrl; esta
    //    consulta sirve para saber en qué punto va.
    if ($receipt->transactionId() !== null) {
        $transaction = $client->transactions()->find($receipt->transactionId());
        \printf("Estado:      %s\n", $transaction['status'] ?? 'desconocido');
    }

    // 4. Inventario publicado y despublicado.
    \printf("Publicados:   %d\n", \count($client->realEstate()->published()));
    \printf("Despublicados:%d\n", \count($client->realEstate()->unpublished()));
} catch (\InvalidArgumentException $exception) {
    // Validación local: no se gastó ningún request.
    \fwrite(\STDERR, 'Payload incompleto: ' . $exception->getMessage() . \PHP_EOL);
    exit(1);
} catch (ApiException $exception) {
    \fwrite(\STDERR, \sprintf(
        "Error %d: %s%s",
        $exception->statusCode() ?? 0,
        $exception->firstErrorMessage() ?? $exception->getMessage(),
        \PHP_EOL
    ));
    exit(1);
}
