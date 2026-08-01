<?php

namespace Tests\Feature;

use App\Filament\Resources\ShippingZoneResource\Pages\CreateShippingZone;
use App\Filament\Resources\ShippingZoneResource\Pages\EditShippingZone;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShippingZoneTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_resolver_para_prioriza_el_match_mas_especifico(): void
    {
        $lima = ShippingZone::create(['name' => 'Lima', 'price' => 10, 'eta_text' => 'x', 'active' => true]);
        $lima->locations()->create(['departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => null]);

        $sjl = ShippingZone::create(['name' => 'Lima Zona Alejada', 'price' => 20, 'eta_text' => 'x', 'active' => true]);
        $sjl->locations()->create(['departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => 'San Juan De Lurigancho']);

        $default = ShippingZone::create(['name' => 'Provincias', 'price' => 15, 'eta_text' => 'x', 'active' => true, 'is_default' => true]);

        // Match exacto departamento+provincia+distrito gana sobre el match solo departamento+provincia
        $this->assertSame('Lima Zona Alejada', ShippingZone::resolverPara('Lima', 'Lima', 'San Juan De Lurigancho')->name);

        // Sin ese distrito puntual, cae al match departamento+provincia
        $this->assertSame('Lima', ShippingZone::resolverPara('Lima', 'Lima', 'Miraflores')->name);

        // Ninguna ubicación matchea -> zona default
        $this->assertSame('Provincias', ShippingZone::resolverPara('Cusco', 'Cusco', 'Cusco')->name);

        // Departamento vacío -> directo a la zona default
        $this->assertSame('Provincias', ShippingZone::resolverPara(null, null, null)->name);
    }

    public function test_resolver_para_ignora_zonas_inactivas(): void
    {
        $zona = ShippingZone::create(['name' => 'Lima', 'price' => 10, 'eta_text' => 'x', 'active' => false]);
        $zona->locations()->create(['departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => null]);

        ShippingZone::create(['name' => 'Provincias', 'price' => 15, 'eta_text' => 'x', 'active' => true, 'is_default' => true]);

        $this->assertSame('Provincias', ShippingZone::resolverPara('Lima', 'Lima', null)->name);
    }

    public function test_is_default_es_excluyente(): void
    {
        $a = ShippingZone::create(['name' => 'A', 'price' => 1, 'eta_text' => 'x', 'active' => true, 'is_default' => true]);
        $b = ShippingZone::create(['name' => 'B', 'price' => 2, 'eta_text' => 'x', 'active' => true]);

        $b->update(['is_default' => true]);

        $this->assertFalse($a->fresh()->is_default);
        $this->assertTrue($b->fresh()->is_default);
    }

    public function test_filament_crea_zona_con_ubicaciones(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateShippingZone::class)
            ->fillForm([
                'name' => 'Lima Metropolitana',
                'price' => 12.50,
                'eta_text' => 'Entrega en 48 a 72 horas útiles',
                'active' => true,
                'locations' => [
                    ['departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => null],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('shipping_zones', ['name' => 'Lima Metropolitana']);
        $this->assertDatabaseHas('shipping_zone_locations', ['departamento' => 'Lima', 'provincia' => 'Lima']);
    }

    public function test_filament_rechaza_ubicacion_duplicada_en_otra_zona(): void
    {
        $this->actingAs($this->admin());

        $existing = ShippingZone::create(['name' => 'Lima', 'price' => 10, 'eta_text' => 'x', 'active' => true]);
        $existing->locations()->create(['departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => null]);

        Livewire::test(CreateShippingZone::class)
            ->fillForm([
                'name' => 'Lima Duplicada',
                'price' => 20,
                'eta_text' => 'x',
                'active' => true,
                'locations' => [
                    ['departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => null],
                ],
            ])
            ->call('create')
            ->assertNotified('Ubicación duplicada');

        $this->assertDatabaseCount('shipping_zones', 1);
    }

    public function test_filament_permite_editar_su_propia_zona_sin_disparar_el_guard(): void
    {
        $this->actingAs($this->admin());

        $zona = ShippingZone::create(['name' => 'Lima', 'price' => 10, 'eta_text' => 'x', 'active' => true]);
        $zona->locations()->create(['departamento' => 'Lima', 'provincia' => 'Lima', 'distrito' => null]);

        Livewire::test(EditShippingZone::class, ['record' => $zona->getRouteKey()])
            ->fillForm(['price' => 99])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(99.0, (float) $zona->fresh()->price);
    }
}
