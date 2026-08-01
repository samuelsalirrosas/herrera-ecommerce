<?php

namespace Tests\Feature;

use App\Filament\Resources\PickupPointResource\Pages\CreatePickupPoint;
use App\Filament\Resources\PickupPointResource\Pages\EditPickupPoint;
use App\Models\PickupPoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PickupPointTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_resolver_para_prioriza_el_match_mas_especifico(): void
    {
        $lima = PickupPoint::create([
            'name' => 'Lima', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 2, 'departamento' => 'Lima', 'active' => true,
        ]);

        $sjl = PickupPoint::create([
            'name' => 'Lima SJL', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 3, 'departamento' => 'Lima', 'provincia' => 'Lima',
            'distrito' => 'San Juan De Lurigancho', 'active' => true,
        ]);

        PickupPoint::create([
            'name' => 'Chanchamayo', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 1, 'departamento' => 'Junin', 'provincia' => 'Chanchamayo',
            'active' => true, 'is_default' => true,
        ]);

        $this->assertSame('Lima SJL', PickupPoint::resolverPara('Lima', 'Lima', 'San Juan De Lurigancho')->name);
        $this->assertSame('Lima', PickupPoint::resolverPara('Lima', 'Lima', 'Miraflores')->name);
        $this->assertSame('Chanchamayo', PickupPoint::resolverPara('Cusco', 'Cusco', 'Cusco')->name);
        $this->assertSame('Chanchamayo', PickupPoint::resolverPara(null, null, null)->name);
    }

    public function test_resolver_exacto_para_no_cae_al_punto_por_defecto(): void
    {
        PickupPoint::create([
            'name' => 'Lima', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 2, 'departamento' => 'Lima', 'active' => true,
        ]);

        PickupPoint::create([
            'name' => 'Chanchamayo', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 1, 'departamento' => 'Junin', 'provincia' => 'Chanchamayo',
            'active' => true, 'is_default' => true,
        ]);

        $this->assertSame('Lima', PickupPoint::resolverExactoPara('Lima', 'Lima', 'Miraflores')?->name);
        // Cajamarca no tiene punto real -- resolverExactoPara debe dar null, a
        // diferencia de resolverPara() que cae al is_default (Chanchamayo).
        $this->assertNull(PickupPoint::resolverExactoPara('Cajamarca', 'Cajamarca', 'Cajamarca'));
        $this->assertSame('Chanchamayo', PickupPoint::resolverPara('Cajamarca', 'Cajamarca', 'Cajamarca')?->name);
    }

    public function test_resolver_para_ignora_puntos_inactivos(): void
    {
        $punto = PickupPoint::create([
            'name' => 'Lima', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 2, 'departamento' => 'Lima', 'active' => false,
        ]);

        PickupPoint::create([
            'name' => 'Default', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 1, 'departamento' => 'Junin', 'active' => true, 'is_default' => true,
        ]);

        $this->assertSame('Default', PickupPoint::resolverPara('Lima', null, null)->name);
    }

    public function test_is_default_es_excluyente(): void
    {
        $a = PickupPoint::create([
            'name' => 'A', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 1, 'departamento' => 'Lima', 'active' => true, 'is_default' => true,
        ]);
        $b = PickupPoint::create([
            'name' => 'B', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 1, 'departamento' => 'Lima', 'active' => true,
        ]);

        $b->update(['is_default' => true]);

        $this->assertFalse($a->fresh()->is_default);
        $this->assertTrue($b->fresh()->is_default);
    }

    public function test_filament_crea_punto_de_retiro(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreatePickupPoint::class)
            ->fillForm([
                'name' => 'Punto de retiro Lima',
                'address' => 'Av. Ejemplo 123, Miraflores, Lima',
                'schedule_text' => 'Lun. a sáb. de 9:00 a.m. a 7:00 p.m.',
                'dias_disponibilidad' => 2,
                'active' => true,
                'departamento' => 'Lima',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pickup_points', ['name' => 'Punto de retiro Lima', 'departamento' => 'Lima']);
    }

    public function test_filament_permite_editar_un_punto_existente(): void
    {
        $this->actingAs($this->admin());

        $punto = PickupPoint::create([
            'name' => 'Lima', 'address' => 'x', 'schedule_text' => 'x',
            'dias_disponibilidad' => 2, 'departamento' => 'Lima', 'active' => true,
        ]);

        Livewire::test(EditPickupPoint::class, ['record' => $punto->getRouteKey()])
            ->fillForm(['address' => 'Nueva dirección 456'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Nueva dirección 456', $punto->fresh()->address);
    }
}
