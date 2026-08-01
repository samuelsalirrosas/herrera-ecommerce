<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Café', 'slug' => 'cafe', 'description' => 'Café tostado y molido de altura, cultivado en Chanchamayo.'],
            ['name' => 'Cacao y Chocolate', 'slug' => 'cacao-y-chocolate', 'description' => 'Cacao, pasta de cacao y chocolate artesanal de origen peruano.'],
            ['name' => 'Bebidas Probióticas', 'slug' => 'bebidas-probioticas', 'description' => 'Bebidas fermentadas a base de café, camu camu y yuca.'],
            ['name' => 'Miel y Derivados', 'slug' => 'miel-y-derivados', 'description' => 'Miel de abeja silvestre y derivados de la selva central.'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name'], 'description' => $category['description'], 'is_active' => true]
            );
        }
    }
}
