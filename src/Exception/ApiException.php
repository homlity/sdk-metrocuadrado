<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Exception;

use Metrocuadrado\Sdk\Http\ApiResponse;

/**
 * Error devuelto por la API (respuesta HTTP no 2xx).
 *
 * `fromResponse()` mapea el status HTTP a la subclase correspondiente.
 * El mensaje nunca incluye credenciales: solo método, path, status y
 * los primeros 500 caracteres del cuerpo de la respuesta.
 */
class ApiException extends MetrocuadradoException
{
    /**
     * Headers de correlación consultados por `trackingId()`, en orden de preferencia.
     *
     * PENDIENTE (falta spec): añadir aquí el/los header(s) de correlación reales
     * que devuelva Metrocuadrado en sus respuestas de error.
     *
     * @var list<string>
     */
    private const TRACKING_HEADERS = [
        'x-tracking-id',
        'x-request-id',
        'x-correlation-id',
    ];

    /**
     * Claves consultadas por `defaultCode()`, en orden de preferencia.
     *
     * PENDIENTE (falta spec): añadir las claves reales del formato de error
     * de Metrocuadrado.
     *
     * @var list<string>
     */
    private const CODE_KEYS = [
        'defaultCode',
        'code',
        'error_code',
        'errorCode',
    ];

    public function __construct(
        string $message,
        private readonly ?ApiResponse $response = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function fromResponse(string $method, string $path, ApiResponse $response): self
    {
        $status = $response->statusCode();
        $shortBody = \substr($response->body(), 0, 500);

        $exceptionClass = match ($status) {
            401, 403 => AuthException::class,
            404 => NotFoundException::class,
            409 => ConflictException::class,
            422 => ValidationException::class,
            429 => RateLimitException::class,
            default => self::class,
        };

        return new $exceptionClass(
            \sprintf(
                'API request failed [%s %s] with status %d. Response: %s',
                $method,
                $path,
                $status,
                $shortBody
            ),
            $response
        );
    }

    public function response(): ?ApiResponse
    {
        return $this->response;
    }

    // ---------------------------------------------------------------
    // Accesores de diagnóstico
    // ---------------------------------------------------------------

    /**
     * Status HTTP de la respuesta, o `null` si no hay respuesta asociada.
     */
    public function statusCode(): ?int
    {
        return $this->response?->statusCode();
    }

    /**
     * Cuerpo JSON decodificado, o `null` si no hay respuesta o el cuerpo
     * no es JSON válido.
     */
    public function json(): mixed
    {
        return $this->response?->json();
    }

    /**
     * Identificador de correlación tomado de los headers de la respuesta,
     * útil para reportar incidencias al soporte del portal.
     */
    public function trackingId(): ?string
    {
        $headers = $this->response?->headers() ?? [];

        foreach (self::TRACKING_HEADERS as $name) {
            $value = $headers[$name] ?? $headers[\strtoupper($name)] ?? null;
            if (\is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    /**
     * Código de error canónico devuelto por la API dentro del cuerpo JSON.
     */
    public function defaultCode(): ?string
    {
        $json = $this->json();
        if (!\is_array($json)) {
            return null;
        }

        foreach (self::CODE_KEYS as $key) {
            $value = $json[$key] ?? null;
            if (\is_string($value) || \is_int($value)) {
                $value = (string) $value;
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * Primer mensaje de error legible del cuerpo JSON.
     *
     * Tolera los formatos `{message}`, `{detail}`, `{errors: [string]}` y
     * `{errors: [{message|detail|msg}]}`.
     *
     * PENDIENTE (falta spec): añadir el formato de error real de Metrocuadrado
     * si difiere de los anteriores.
     */
    public function firstErrorMessage(): ?string
    {
        $json = $this->json();
        if (!\is_array($json)) {
            return null;
        }

        foreach (['message', 'detail'] as $key) {
            $value = $json[$key] ?? null;
            if (\is_string($value) && $value !== '') {
                return $value;
            }
        }

        $errors = $json['errors'] ?? null;
        if (!\is_array($errors) || $errors === []) {
            return null;
        }

        $first = \reset($errors);

        if (\is_string($first) && $first !== '') {
            return $first;
        }

        if (\is_array($first)) {
            foreach (['message', 'detail', 'msg'] as $key) {
                $value = $first[$key] ?? null;
                if (\is_string($value) && $value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }
}
