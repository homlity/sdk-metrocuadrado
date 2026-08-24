<?php

declare(strict_types=1);

namespace Metrocuadrado\Sdk\Tests;

use Metrocuadrado\Sdk\Schema\PayloadValidator;
use Metrocuadrado\Sdk\Schema\SchemaCatalog;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PayloadValidatorTest extends TestCase
{
    private function validator(): PayloadValidator
    {
        return new PayloadValidator(new SchemaCatalog(__DIR__ . '/fixtures/openapi-fixture.json'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validItem(): array
    {
        return [
            'code' => 'ABC-1',
            'kind' => 'alpha',
            'size' => 3,
            'active' => true,
            'owner' => ['id' => 'u-1', 'name' => 'Ana'],
        ];
    }

    public function testAcceptsValidPayloadInBothModes(): void
    {
        $this->validator()->validate([$this->validItem()], 'ThingPOST');
        $this->validator()->validate([$this->validItem()], 'ThingPOST', strict: true);

        $this->addToAssertionCount(2);
    }

    /**
     * @return list<array{string}>
     */
    public static function requiredFieldProvider(): array
    {
        return [['code'], ['kind']];
    }

    #[DataProvider('requiredFieldProvider')]
    public function testRejectsMissingRequiredField(string $field): void
    {
        $item = $this->validItem();
        unset($item[$field]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(\sprintf('Missing required field `%s`', $field));

        $this->validator()->validate([$item], 'ThingPOST');
    }

    public function testErrorMessageCitesItemIndex(): void
    {
        $second = $this->validItem();
        unset($second['code']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('at index 1');

        $this->validator()->validate([$this->validItem(), $second], 'ThingPOST');
    }

    public function testRejectsEmptyPayload(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('At least one `ThingPOST` item is required.');

        $this->validator()->validate([], 'ThingPOST');
    }

    public function testRejectsNonArrayItem(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must be an object/array');

        $this->validator()->validate(['not-an-object'], 'ThingPOST');
    }

    public function testStrictRejectsInvalidEnumValue(): void
    {
        $item = ['code' => 'A', 'kind' => 'gamma'];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Allowed: "alpha", "beta"');

        $this->validator()->validate([$item], 'ThingPOST', strict: true);
    }

    /**
     * @return list<array{string, mixed, string}>
     */
    public static function invalidTypeProvider(): array
    {
        return [
            ['size', 'tres', 'integer'],
            ['active', 'yes', 'boolean'],
            ['code', 123, 'string'],
        ];
    }

    #[DataProvider('invalidTypeProvider')]
    public function testStrictRejectsInvalidType(string $field, mixed $value, string $expectedType): void
    {
        $item = $this->validItem();
        $item[$field] = $value;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(\sprintf('Field `%s` at index 0 must be of type %s', $field, $expectedType));

        $this->validator()->validate([$item], 'ThingPOST', strict: true);
    }

    public function testStrictRejectsMissingNestedRequiredField(): void
    {
        $item = $this->validItem();
        $item['owner'] = ['name' => 'Ana'];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required nested field `owner.id` at index 0.');

        $this->validator()->validate([$item], 'ThingPOST', strict: true);
    }

    public function testBasicModeIgnoresTypesAndEnums(): void
    {
        $item = ['code' => 123, 'kind' => 'gamma'];

        $this->validator()->validate([$item], 'ThingPOST');

        $this->addToAssertionCount(1);
    }

    public function testStrictIgnoresUndeclaredFields(): void
    {
        $item = $this->validItem();
        $item['undeclared'] = ['anything' => true];

        $this->validator()->validate([$item], 'ThingPOST', strict: true);

        $this->addToAssertionCount(1);
    }

    public function testNullValuesSkipTypeCheck(): void
    {
        $item = $this->validItem();
        $item['size'] = null;

        $this->validator()->validate([$item], 'ThingPOST', strict: true);

        $this->addToAssertionCount(1);
    }
}
