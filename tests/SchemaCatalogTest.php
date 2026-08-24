<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests;

use Metrocuadrado\Sdk\Schema\SchemaCatalog;
use PHPUnit\Framework\TestCase;

final class SchemaCatalogTest extends TestCase
{
    private function catalog(): SchemaCatalog
    {
        return new SchemaCatalog(__DIR__ . '/fixtures/openapi-fixture.json');
    }

    public function testReadsInfo(): void
    {
        $catalog = $this->catalog();

        self::assertSame('Fixture API', $catalog->title());
        self::assertSame('9.9.9', $catalog->version());
    }

    public function testOperationsAreExtracted(): void
    {
        $operationIds = \array_column($this->catalog()->operations(), 'operationId');

        self::assertContains('createThing', $operationIds);
        self::assertContains('listThings', $operationIds);
    }

    public function testOperationLookupById(): void
    {
        $operation = $this->catalog()->operation('createThing');

        self::assertNotNull($operation);
        self::assertSame('POST', $operation['method']);
        self::assertSame('/things', $operation['path']);
        self::assertSame('dryRun', $operation['parameters'][0]['name']);
    }

    public function testUnknownOperationReturnsNull(): void
    {
        self::assertNull($this->catalog()->operation('nope'));
    }

    public function testRequiredFieldsFromArraySchema(): void
    {
        self::assertSame(['code', 'kind'], $this->catalog()->requiredFields('ThingPOST'));
    }

    public function testRequiredFieldsFromPlainObjectSchema(): void
    {
        self::assertSame(['id'], $this->catalog()->requiredFields('PlainObject'));
    }

    public function testEnumValues(): void
    {
        self::assertSame(['alpha', 'beta'], $this->catalog()->enumValues('ThingPOST', 'kind'));
        self::assertNull($this->catalog()->enumValues('ThingPOST', 'size'));
    }

    public function testItemSchemaUnwrapsArrays(): void
    {
        $itemSchema = $this->catalog()->itemSchema('ThingPOST');

        self::assertSame('object', $itemSchema['type']);
        self::assertArrayHasKey('code', $itemSchema['properties']);
    }

    public function testUnknownSchemaThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->catalog()->schema('DoesNotExist');
    }

    public function testMissingFileFailsLoudly(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('OpenAPI file not found');

        new SchemaCatalog(__DIR__ . '/fixtures/nope.json');
    }

    public function testInvalidJsonFailsLoudly(): void
    {
        $path = \sys_get_temp_dir() . '/mc-invalid-openapi-' . \uniqid() . '.json';
        \file_put_contents($path, '{not valid json');

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('Invalid OpenAPI JSON');

            new SchemaCatalog($path);
        } finally {
            @\unlink($path);
        }
    }
}
