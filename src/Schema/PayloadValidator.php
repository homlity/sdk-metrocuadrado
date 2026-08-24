<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Schema;

/**
 * Valida un payload localmente ANTES de enviarlo, para que un cuerpo
 * malformado nunca gaste un request contra la API.
 *
 * Es genérico: recibe el nombre del schema del OpenAPI y toma de ahí los
 * requeridos, tipos y enums. Nada está hardcodeado. Los validadores por
 * recurso (`<Recurso>PayloadValidator`) envolverán esta clase fijando el
 * nombre del schema una vez se disponga de la especificación oficial.
 *
 * Todo fallo de validación local lanza `InvalidArgumentException`.
 */
final class PayloadValidator
{
    public function __construct(private readonly SchemaCatalog $catalog)
    {
    }

    /**
     * @param array<int, mixed> $items      Lista de items a validar.
     * @param string            $schemaName Nombre del schema en `components.schemas`.
     * @param bool              $strict     Además de los requeridos, valida tipos,
     *                                      enums y requeridos anidados.
     */
    public function validate(array $items, string $schemaName, bool $strict = false): void
    {
        $this->validateRequiredFields($items, $schemaName, $this->catalog->requiredFields($schemaName));

        if ($strict) {
            $this->validateStrictSchema($items, $this->catalog->itemSchema($schemaName));
        }
    }

    // ---------------------------------------------------------------
    // Validación básica: requeridos de primer nivel
    // ---------------------------------------------------------------

    /**
     * @param array<int, mixed> $items
     * @param list<string>      $requiredFields
     */
    private function validateRequiredFields(array $items, string $schemaName, array $requiredFields): void
    {
        if ($items === []) {
            throw new \InvalidArgumentException(\sprintf('At least one `%s` item is required.', $schemaName));
        }

        foreach ($items as $index => $item) {
            if (!\is_array($item)) {
                throw new \InvalidArgumentException(
                    \sprintf('Payload item at index %d must be an object/array.', $index)
                );
            }

            foreach ($requiredFields as $field) {
                if (!\array_key_exists($field, $item)) {
                    throw new \InvalidArgumentException(\sprintf(
                        'Missing required field `%s` in `%s` payload at index %d.',
                        $field,
                        $schemaName,
                        $index
                    ));
                }
            }
        }
    }

    // ---------------------------------------------------------------
    // Validación estricta: tipos, enums y requeridos anidados
    // ---------------------------------------------------------------

    /**
     * @param array<int, mixed>    $items
     * @param array<string, mixed> $itemSchema
     */
    private function validateStrictSchema(array $items, array $itemSchema): void
    {
        $properties = \is_array($itemSchema['properties'] ?? null) ? $itemSchema['properties'] : [];

        foreach ($items as $index => $item) {
            if (!\is_array($item)) {
                continue; // ya reportado en la validación básica
            }

            foreach ($item as $field => $value) {
                $propSchema = $properties[(string) $field] ?? null;
                if (!\is_array($propSchema) || $propSchema === []) {
                    continue; // campo no declarado en el schema: se omite
                }

                $this->validatePropertyValue((string) $field, $value, $propSchema, (int) $index);
            }

            foreach ($properties as $propName => $propSchema) {
                if (!\is_array($propSchema) || !\array_key_exists($propName, $item)) {
                    continue;
                }

                $nested = $item[$propName];
                if (\is_array($nested) && isset($propSchema['properties'])) {
                    $this->validateNestedRequired((string) $propName, $nested, $propSchema, (int) $index);
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $propSchema
     */
    private function validatePropertyValue(string $field, mixed $value, array $propSchema, int $index): void
    {
        if (isset($propSchema['type']) && $value !== null) {
            $expectedType = (string) $propSchema['type'];

            $typeMatches = match ($expectedType) {
                'string' => \is_string($value),
                'integer' => \is_int($value),
                'number' => \is_int($value) || \is_float($value),
                'boolean' => \is_bool($value),
                // En PHP tanto los arrays como los objetos JSON llegan como array.
                'array', 'object' => \is_array($value),
                default => true,
            };

            if (!$typeMatches) {
                throw new \InvalidArgumentException(\sprintf(
                    'Field `%s` at index %d must be of type %s, got %s.',
                    $field,
                    $index,
                    $expectedType,
                    \get_debug_type($value)
                ));
            }
        }

        if (isset($propSchema['enum']) && \is_array($propSchema['enum']) && !\is_array($value)) {
            if (!\in_array($value, $propSchema['enum'], strict: true)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Field `%s` at index %d has invalid value %s. Allowed: %s.',
                    $field,
                    $index,
                    (string) \json_encode($value),
                    \implode(', ', \array_map(
                        static fn ($allowed): string => (string) \json_encode($allowed),
                        $propSchema['enum']
                    ))
                ));
            }
        }
    }

    /**
     * @param array<string, mixed> $nested
     * @param array<string, mixed> $propSchema
     */
    private function validateNestedRequired(string $parentField, array $nested, array $propSchema, int $index): void
    {
        $required = \is_array($propSchema['required'] ?? null) ? $propSchema['required'] : [];

        foreach ($required as $subField) {
            if (!\is_string($subField)) {
                continue;
            }

            if (!\array_key_exists($subField, $nested)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Missing required nested field `%s.%s` at index %d.',
                    $parentField,
                    $subField,
                    $index
                ));
            }
        }
    }
}
