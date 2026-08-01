<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\Badge;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Filament es usado por un admin que no es el dueño del negocio -- estas
 * pruebas cubren los errores de captura más comunes de un formulario de
 * registro de producto de ecommerce: precio en 0/negativo (base y por
 * variante), descuento que iguala o supera el precio, variantes duplicadas,
 * y que no se pueda guardar sin foto.
 */
class ProductResourceValidationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function category(): Category
    {
        return Category::create(['name' => 'Café', 'slug' => 'cafe-' . uniqid(), 'is_active' => true]);
    }

    private function validImage(): UploadedFile
    {
        return UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg');
    }

    private function baseFormData(Category $category): array
    {
        return [
            'brand' => 'Herrera',
            'name' => ['es' => 'Producto de prueba ' . uniqid()],
            'category_id' => $category->id,
            'image' => [$this->validImage()],
        ];
    }

    public function test_rejects_base_price_of_zero_when_product_has_no_variants(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 0,
                'variants' => [],
            ]))
            ->call('create')
            ->assertHasFormErrors(['price' => 'min']);
    }

    public function test_rejects_negative_base_price(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => -10,
                'variants' => [],
            ]))
            ->call('create')
            ->assertHasFormErrors(['price' => 'min']);
    }

    public function test_rejects_variant_price_of_zero(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 10,
                'variants' => [
                    ['name' => '250 gr', 'price' => 0],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['variants.0.price' => 'min']);
    }

    public function test_rejects_negative_variant_price(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 10,
                'variants' => [
                    ['name' => '250 gr', 'price' => -5],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['variants.0.price' => 'min']);
    }

    public function test_rejects_missing_image(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'brand' => 'Herrera',
                'name' => ['es' => 'Producto sin foto ' . uniqid()],
                'category_id' => $category->id,
                'price' => 10,
                'variants' => [],
                // 'image' omitido a propósito.
            ])
            ->call('create')
            ->assertHasFormErrors(['image' => 'required']);
    }

    public function test_rejects_duplicate_variant_names(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 10,
                'variants' => [
                    ['name' => '250 gr', 'price' => 20],
                    ['name' => '250 gr', 'price' => 35],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['variants.0.name' => 'Ya agregaste una variación con este mismo nombre.']);
    }

    public function test_rejects_fixed_variant_discount_equal_to_variant_price(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 10,
                'variants' => [
                    [
                        'name' => '250 gr',
                        'price' => 30,
                        'discount_type' => 'fixed',
                        'discount_value' => 30,
                    ],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['variants.0.discount_value' => 'max']);
    }

    public function test_rejects_fixed_variant_discount_greater_than_variant_price(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 10,
                'variants' => [
                    [
                        'name' => '250 gr',
                        'price' => 30,
                        'discount_type' => 'fixed',
                        'discount_value' => 50,
                    ],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['variants.0.discount_value' => 'max']);
    }

    public function test_rejects_general_discount_value_of_zero(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 10,
                'variants' => [],
                'discount_type' => 'percentage',
                'discount_value' => 0,
            ]))
            ->call('create')
            ->assertHasFormErrors(['discount_value' => 'min']);
    }

    public function test_rejects_general_fixed_discount_equal_to_lowest_variant_price(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 10,
                'variants' => [
                    ['name' => '250 gr', 'price' => 30],
                    ['name' => '500 gr', 'price' => 55],
                ],
                'discount_type' => 'fixed',
                'discount_value' => 30,
            ]))
            ->call('create')
            ->assertHasFormErrors(['discount_value' => 'max']);
    }

    public function test_rejects_general_percentage_discount_over_100(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 10,
                'variants' => [],
                'discount_type' => 'percentage',
                'discount_value' => 150,
            ]))
            ->call('create')
            ->assertHasFormErrors(['discount_value' => 'max']);
    }

    public function test_creates_product_successfully_with_valid_data(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 10,
                'variants' => [
                    ['name' => '250 gr', 'price' => 20],
                    ['name' => '500 gr', 'price' => 35],
                ],
                'discount_type' => 'percentage',
                'discount_value' => 10,
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('products', 1);
        $product = Product::first();
        $this->assertNotEmpty($product->image);
        $this->assertCount(2, $product->variants);
    }

    public function test_creates_product_without_variants_using_base_price_successfully(): void
    {
        $this->actingAs($this->admin());
        $category = $this->category();

        Livewire::test(CreateProduct::class)
            ->fillForm(array_merge($this->baseFormData($category), [
                'price' => 25,
                'variants' => [],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', ['price' => 25]);
    }
}
