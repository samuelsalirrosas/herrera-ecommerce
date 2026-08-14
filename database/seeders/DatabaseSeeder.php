<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        if (! User::where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'is_admin' => true,
            ]);
        }

        $this->call([
            AdminUserSeeder::class,
            BadgeSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            ShippingZoneSeeder::class,
            PickupPointSeeder::class,
            ShippingFreeRuleSeeder::class,
            PaymentMethodSeeder::class,
            TestimonialSeeder::class,
            // Al final a propósito: depende de que ya existan tanto los
            // productos (ProductSeeder) como los puntos de venta activos
            // (PickupPointSeeder) para poder registrar una "entrada" real de
            // stock (ver CatalogStockSeeder).
            CatalogStockSeeder::class,
            // Matriz "TEST - ..." de variantes × stock para pruebas manuales
            // en /tienda -- a diferencia de TestEdgeCaseProductSeeder (manual-
            // only, se borra después), este SÍ va acá porque el pedido es
            // verlo en la tienda real (ver su docblock).
            VariantStockTestSeeder::class,
        ]);
    }
}
