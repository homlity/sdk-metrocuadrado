<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Schema;

/**
 * Lee en runtime el snapshot versionado del OpenAPI oficial guardado en
 * `resources/openapi/`. Falla ruidosamente si el archivo no existe, no se
 * puede leer o no es JSON válido: el SDK nunca asume un esquema.
 *
 * Los accesores son genéricos (por nombre de schema); los accesores por
 * recurso se añadirán cuando la especificación oficial esté disponible.
 */
final class SchemaCatalog
{
    /**
     * @var array<string, mixed>
     */
    private array $spec;

    public function __construct(?string $openApiFilePath = null)
    {
        $path = $openApiFilePath ?? self::defaultOpenApiPath();

        if (!\is_file($path)) {
            throw new \RuntimeException(\sprintf('OpenAPI file not found: %s', $path));
        }

        $raw = \file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException(\sprintf('Unable to read OpenAPI file: %s', $path));
        }

        $decoded = \json_decode($raw, true);
        if (!\is_array($decoded)) {
            throw new \RuntimeException(\sprintf('Invalid OpenAPI JSON in: %s', $path));
        }

        $this->spec = $decoded;
    }

    public function title(): string
    {
        return (string) ($this->spec['info']['title'] ?? '');
    }

    public function version(): string
    {
        return (string) ($this->spec['info']['version'] ?? '');
    }

    /**
     * @return list<array{method: string, path: string, operationId: string, parameters: array<int, array<string, mixed>>}>
     */
    public function operations(): array
    {
        $operations = [];

        foreach (($this->spec['paths'] ?? []) as $path => $methods) {
            if (!\is_array($methods)) {
                continue;
            }

            foreach ($methods as $method => $operation) {
                if (!\is_array($operation)) {
                    continue;
                }

                $operations[] = [
                    'method' => \strtoupper((string) $method),
                    'path' => (string) $path,
                    'operationId' => (string) ($operation['operationId'] ?? ''),
                    'parameters' => \is_array($operation['parameters'] ?? null) ? $operation['parameters'] : [],
                ];
            }
        }

        return $operations;
    }

    /**
     * @return array{method: string, path: string, operationId: string, parameters: array<int, array<string, mixed>>}|null
     */
    public function operation(string $operationId): ?array
    {
        foreach ($this->operations() as $operation) {
            if ($operation['operationId'] === $operationId) {
                return $operation;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(string $name): array
    {
        $schema = $this->spec['components']['schemas'][$name] ?? null;

        if (!\is_array($schema)) {
            throw new \InvalidArgumentException(\sprintf('Schema `%s` not found in OpenAPI.', $name));
        }

        return $schema;
    }

    /**
     * Schema del item individual: si `$name` es un schema de tipo array,
     * devuelve su `items`; si es un objeto, se devuelve tal cual.
     *
     * @return array<string, mixed>
     */
    public function itemSchema(string $name): array
    {
        $schema = $this->schema($name);
        $items = $schema['items'] ?? null;

        return \is_array($items) ? $items : $schema;
    }

    /**
     * Campos requeridos de primer nivel del item de `$name`.
     *
     * @return list<string>
     */
    public function requiredFields(string $name): array
    {
        $required = $this->itemSchema($name)['required'] ?? [];

        if (!\is_array($required)) {
            return [];
        }

        return \array_values(\array_filter($required, static fn ($value): bool => \is_string($value)));
    }

    /**
     * Valores permitidos (`enum`) de una propiedad del item de `$name`,
     * o `null` si la propiedad no declara enum.
     *
     * @return list<scalar>|null
     */
    public function enumValues(string $name, string $property): ?array
    {
        $enum = $this->itemSchema($name)['properties'][$property]['enum'] ?? null;

        return \is_array($enum) ? \array_values($enum) : null;
    }

    /**
     * Ruta por defecto del snapshot oficial versionado.
     * Resuelve el único `metrocuadrado-*.json` presente en `resources/openapi/`.
     */
    private static function defaultOpenApiPath(): string
    {
        $directory = \dirname(__DIR__, 2) . '/resources/openapi';
        $matches = \glob($directory . '/metrocuadrado-*.json') ?: [];

        if (\count($matches) === 1) {
            return $matches[0];
        }

        if ($matches === []) {
            throw new \RuntimeException(\sprintf(
                'No versioned OpenAPI snapshot found in %s. '
                . 'Place the official Metrocuadrado specification as '
                . 'metrocuadrado-<nombre-oficial>-<version>.json, or pass an explicit path.',
                $directory
            ));
        }

        throw new \RuntimeException(\sprintf(
            'Multiple OpenAPI snapshots found in %s; pass an explicit path to SchemaCatalog.',
            $directory
        ));
    }
}
