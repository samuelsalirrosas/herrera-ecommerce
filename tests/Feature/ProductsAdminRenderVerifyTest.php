<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Dos bugs puntuales encontrados al diagnosticar "no veo las columnas/el
 * botón Editar en /admin/products/products" -- eso resultó ser caché de
 * navegador (el HTML servido ya traía todo bien, verificado con una petición
 * HTTP real), pero en el camino aparecieron estos dos bugs de verdad, sin
 * relación con el reporte original.
 */
class ProductsAdminRenderVerifyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * User::create()/factory()->create() sin pasar is_admin explícito deja
     * ese atributo SIN SETEAR en la instancia en memoria (la fila real en BD
     * sí queda en 0, columna NOT NULL DEFAULT 0 -- pero Eloquent no relee ese
     * default aplicado por la BD) -- acceder a is_admin en esa instancia
     * puntual da null. canAccessPanel() (`: bool`) tronaba con TypeError en
     * vez de simplemente negar el acceso. Ver User::canAccessPanel().
     */
    public function test_canaccesspanel_no_truena_con_is_admin_sin_setear(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->canAccessPanel(filament()->getPanel('admin')));
    }

    public function test_columna_precio_tiene_label_en_espanol(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin, 'admin');

        Product::create([
            'category_id' => null,
            'name' => 'Producto Test',
            'slug' => 'producto-test-precio-label',
            'brand' => 'Marca',
            'price' => 30,
            'is_active' => true,
        ]);

        Livewire::test(ListProducts::class)
            ->assertSee('Precio');
    }
}
