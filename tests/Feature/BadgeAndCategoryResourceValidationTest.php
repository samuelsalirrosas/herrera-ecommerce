<?php

namespace Tests\Feature;

use App\Filament\Resources\BadgeResource\Pages\CreateBadge;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Models\Badge;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BadgeAndCategoryResourceValidationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    // No hay test de "rechaza nombre de badge duplicado": esa validación se
    // eliminó al hacer Badge::name traducible (JSON {"es","en"}) -- ver la
    // migración 2026_07_29_034951_translate_name_on_badges_table para el
    // porqué (Rule::unique() de Filament compara contra el blob JSON
    // completo, no contra el texto en un idioma puntual).

    public function test_allows_same_badge_name_in_a_different_group(): void
    {
        $this->actingAs($this->admin());

        Badge::create(['name' => 'Envío gratis', 'group' => 'principal', 'color_variant' => 'default', 'sort_order' => 0]);

        Livewire::test(CreateBadge::class)
            ->fillForm([
                'name' => ['es' => 'Envío gratis'],
                'group' => 'secundario',
                'color_variant' => 'default',
                'sort_order' => 0,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('badges', 2);
    }

    public function test_badge_saves_spanish_and_english_name(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateBadge::class)
            ->fillForm([
                'name' => ['es' => 'Edición limitada', 'en' => 'Limited edition'],
                'group' => 'principal',
                'color_variant' => 'special',
                'sort_order' => 0,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $badge = Badge::firstWhere('color_variant', 'special');
        $this->assertSame('Edición limitada', $badge->getTranslation('name', 'es', false));
        $this->assertSame('Limited edition', $badge->getTranslation('name', 'en', false));
    }

    public function test_badge_english_name_falls_back_to_spanish_when_left_empty(): void
    {
        $badge = Badge::create(['name' => 'Agotado', 'group' => 'principal', 'color_variant' => 'default', 'sort_order' => 0]);

        app()->setLocale('en');
        $this->assertSame('Agotado', $badge->fresh()->name);
        app()->setLocale('es');
    }

    public function test_rejects_duplicate_category_slug(): void
    {
        $this->actingAs($this->admin());

        Category::create(['name' => 'Café', 'slug' => 'cafe', 'is_active' => true]);

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => ['es' => 'Café Repetido'],
                'slug' => 'cafe',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);
    }

    public function test_category_slug_auto_generates_from_spanish_name(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => ['es' => 'Bebidas Probióticas'],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', ['slug' => 'bebidas-probioticas']);
    }

    public function test_category_saves_spanish_and_english_name(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => ['es' => 'Miel y Derivados', 'en' => 'Honey and Derivatives'],
                'slug' => 'miel-y-derivados-en',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = Category::firstWhere('slug', 'miel-y-derivados-en');
        $this->assertSame('Miel y Derivados', $category->getTranslation('name', 'es', false));
        $this->assertSame('Honey and Derivatives', $category->getTranslation('name', 'en', false));
    }

    public function test_category_saves_spanish_and_english_description(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => ['es' => 'Cacao'],
                'slug' => 'cacao-desc-test',
                'description' => [
                    'es' => 'Cacao y chocolate artesanal.',
                    'en' => 'Artisanal cacao and chocolate.',
                ],
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = Category::firstWhere('slug', 'cacao-desc-test');
        $this->assertSame('Cacao y chocolate artesanal.', $category->getTranslation('description', 'es', false));
        $this->assertSame('Artisanal cacao and chocolate.', $category->getTranslation('description', 'en', false));
    }

    public function test_category_english_description_falls_back_to_spanish_when_left_empty(): void
    {
        $category = Category::create([
            'name' => 'Miel',
            'slug' => 'miel-fallback-test',
            'description' => 'Miel de abeja silvestre.',
            'is_active' => true,
        ]);

        app()->setLocale('en');
        $this->assertSame('Miel de abeja silvestre.', $category->fresh()->description);
        app()->setLocale('es');
    }
}
