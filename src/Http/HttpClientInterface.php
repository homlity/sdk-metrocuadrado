<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Http;

interface HttpClientInterface
{
    /**
     * @param array{
     *   query?: array<string, scalar|array<scalar>|null>,
     *   headers?: array<string, string>,
     *   json?: mixed,
     *   body?: string,
     *   authenticated?: bool
     * } $options
     *
     * `authenticated` sólo lo interpreta `AuthenticatedHttpClient`: con `false`
     * la petición sale sin el JWT. Las demás implementaciones lo ignoran.
     */
    public function request(string $method, string $path, array $options = []): ApiResponse;
}
