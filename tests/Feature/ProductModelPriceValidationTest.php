<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Segunda capa de validación (a nivel de modelo) de precio > 0, para cubrir
 * flujos que no pasan por el formulario de Filament: Product::create()
 * directo, seeders, tinker, etc. Ver ProductResourceValidationTest para la
 * validación equivalente en el formulario.
 */
class ProductModelPriceValidationTest extends TestCase
{
    use RefreshDatabase;

    private function baseAttributes(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Producto de prueba ' . uniqid(),
            'slug' => 'producto-de-prueba-' . uniqid(),
            'variants' => [],
            'price' => 10,
        ], $overrides);
    }

    public function test_rejects_base_price_of_zero_when_product_has_no_variants(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Product::create($this->baseAttributes(['price' => 0, 'variants' => []]));

        $this->assertDatabaseCount('products', 0);
    }

    public function test_rejects_negative_base_price_when_product_has_no_variants(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Product::create($this->baseAttributes(['price' => -5, 'variants' => []]));

        $this->assertDatabaseCount('products', 0);
    }

    public function test_rejects_variant_price_of_zero(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Product::create($this->baseAttributes([
            'price' => 10,
            'variants' => [
                ['name' => '250 gr', 'price' => 0],
            ],
        ]));

        $this->assertDatabaseCount('products', 0);
    }

    public function test_rejects_negative_variant_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Product::create($this->baseAttributes([
            'price' => 10,
            'variants' => [
                ['name' => '250 gr', 'price' => -20],
            ],
        ]));

        $this->assertDatabaseCount('products', 0);
    }

    public function test_allows_zero_base_price_when_product_has_variants(): void
    {
        $product = Product::create($this->baseAttributes([
            'price' => 0,
            'variants' => [
                ['name' => '250 gr', 'price' => 20],
            ],
        ]));

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_allows_valid_product_without_variants(): void
    {
        $product = Product::create($this->baseAttributes(['price' => 15, 'variants' => []]));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'price' => 15]);
    }
}
