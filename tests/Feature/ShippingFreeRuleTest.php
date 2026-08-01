<?php

namespace Tests\Feature;

use App\Filament\Resources\ShippingFreeRuleResource\Pages\CreateShippingFreeRule;
use App\Filament\Resources\ShippingFreeRuleResource\Pages\EditShippingFreeRule;
use App\Models\ShippingFreeRule;
use App\Models\User;
use App\Support\ShippingFreeRules\ShippingFreeRuleResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShippingFreeRuleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    /** La migración inserta esta regla para no perder la promoción ya activa en producción. */
    private function desactivarReglaMigrada(): void
    {
        ShippingFreeRule::where('type', 'any_product_badge')->update(['active' => false]);
    }

    private function item(bool $tieneEnvioGratis): array
    {
        return ['tiene_envio_gratis' => $tieneEnvioGratis];
    }

    public function test_migracion_deja_activa_la_regla_any_product_badge_por_defecto(): void
    {
        $this->assertDatabaseHas('shipping_free_rules', [
            'type' => 'any_product_badge',
            'active' => true,
        ]);
    }

    public function test_min_order_amount_libera_envio_cuando_el_subtotal_alcanza_el_minimo(): void
    {
        $this->desactivarReglaMigrada();
        ShippingFreeRule::create([
            'name' => 'Envío gratis desde S/ 100',
            'type' => 'min_order_amount',
            'value' => 100,
            'active' => true,
        ]);

        $cartItems = [$this->item(false), $this->item(false)];

        $this->assertFalse(ShippingFreeRuleResolver::envioGratisAplica($cartItems, 99.99));
        $this->assertTrue(ShippingFreeRuleResolver::envioGratisAplica($cartItems, 100));
        $this->assertTrue(ShippingFreeRuleResolver::envioGratisAplica($cartItems, 150));
    }

    public function test_all_products_badge_exige_que_todos_los_productos_tengan_el_badge(): void
    {
        $this->desactivarReglaMigrada();
        ShippingFreeRule::create([
            'name' => 'Envío gratis (todos con badge)',
            'type' => 'all_products_badge',
            'value' => null,
            'active' => true,
        ]);

        $todosConBadge = [$this->item(true), $this->item(true)];
        $mezcla = [$this->item(true), $this->item(false)];
        $ningunoConBadge = [$this->item(false), $this->item(false)];

        $this->assertTrue(ShippingFreeRuleResolver::envioGratisAplica($todosConBadge, 50));
        $this->assertFalse(ShippingFreeRuleResolver::envioGratisAplica($mezcla, 50));
        $this->assertFalse(ShippingFreeRuleResolver::envioGratisAplica($ningunoConBadge, 50));
    }

    public function test_any_product_badge_basta_con_un_solo_producto(): void
    {
        // Regla migrada, ya activa por defecto -- no hace falta crearla.
        $mezcla = [$this->item(true), $this->item(false)];
        $ningunoConBadge = [$this->item(false), $this->item(false)];

        $this->assertTrue(ShippingFreeRuleResolver::envioGratisAplica($mezcla, 50));
        $this->assertFalse(ShippingFreeRuleResolver::envioGratisAplica($ningunoConBadge, 50));
    }

    public function test_reglas_inactivas_se_ignoran(): void
    {
        $this->desactivarReglaMigrada();
        ShippingFreeRule::create([
            'name' => 'Regla apagada',
            'type' => 'min_order_amount',
            'value' => 10,
            'active' => false,
        ]);

        $this->assertFalse(ShippingFreeRuleResolver::envioGratisAplica([$this->item(false)], 9999));
    }

    public function test_con_dos_reglas_activas_basta_con_que_una_se_cumpla(): void
    {
        $this->desactivarReglaMigrada();
        ShippingFreeRule::create([
            'name' => 'Monto mínimo alto (no se cumple)',
            'type' => 'min_order_amount',
            'value' => 500,
            'active' => true,
        ]);
        ShippingFreeRule::create([
            'name' => 'Al menos 1 con badge',
            'type' => 'any_product_badge',
            'value' => null,
            'active' => true,
        ]);

        $cartItems = [$this->item(true), $this->item(false)];

        // El subtotal no alcanza los S/ 500, pero la segunda regla sí se cumple (OR).
        $this->assertTrue(ShippingFreeRuleResolver::envioGratisAplica($cartItems, 50));
    }

    public function test_filament_crea_regla_de_monto_minimo(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateShippingFreeRule::class)
            ->fillForm([
                'name' => 'Envío gratis desde S/ 100',
                'type' => 'min_order_amount',
                'value' => 100,
                'active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('shipping_free_rules', [
            'name' => 'Envío gratis desde S/ 100',
            'type' => 'min_order_amount',
            'active' => true,
        ]);
    }

    public function test_filament_descarta_value_al_editar_a_un_tipo_que_no_lo_usa(): void
    {
        $this->actingAs($this->admin());

        $regla = ShippingFreeRule::create([
            'name' => 'Regla',
            'type' => 'min_order_amount',
            'value' => 100,
            'active' => true,
        ]);

        Livewire::test(EditShippingFreeRule::class, ['record' => $regla->getRouteKey()])
            ->fillForm(['type' => 'any_product_badge'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($regla->fresh()->value);
    }
}
