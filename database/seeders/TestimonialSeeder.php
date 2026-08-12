<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/**
 * Migra las 4 recomendaciones que antes vivían hardcodeadas en
 * lang/{es,en}/home.php (clave "testimonials") al módulo administrable del
 * panel (App\Models\Testimonial). Las fotos ya existían en public/images/.
 * Idempotente: no duplica si ya existe una recomendación con el mismo nombre.
 */
class TestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $testimonials = [
            [
                'quote' => [
                    'es' => 'Su modelo de gestión es un referente. La perfecta trazabilidad desde la finca hasta el empaque garantiza una calidad excepcional en su café y cacao, apoyando el comercio justo.',
                    'en' => 'Their management model is a benchmark. Perfect traceability from farm to package guarantees exceptional quality in their coffee and cacao, supporting fair trade.',
                ],
                'img' => 'experto1.png',
                'name' => 'Christian Peñaloza',
                'role' => [
                    'es' => 'Agronegocios, UNALM',
                    'en' => 'Agribusiness, UNALM',
                ],
                'sort_order' => 0,
            ],
            [
                'quote' => [
                    'es' => 'En la mesa de cata, el Café Herrera destaca por su asombrosa limpieza y acidez brillante. Sus notas frutales y cuerpo sedoso demuestran un tostado magistral. De especialidad indiscutible.',
                    'en' => 'At the cupping table, Herrera Coffee stands out for its remarkable clarity and bright acidity. Its fruity notes and silky body show masterful roasting. Undeniably specialty grade.',
                ],
                'img' => 'experto4.png',
                'name' => 'Keyns Valdez',
                'role' => [
                    'es' => 'Catador Q Grader',
                    'en' => 'Q Grader Cupper',
                ],
                'sort_order' => 1,
            ],
            [
                'quote' => [
                    'es' => 'El manejo agronómico de sus parcelas es impecable. El uso de prácticas sostenibles y la selección genética en sus cacaotales se refleja directamente en la pureza superior de sus derivados.',
                    'en' => "Their plots' agronomic management is impeccable. The use of sustainable practices and genetic selection in their cacao groves is directly reflected in the superior purity of their by-products.",
                ],
                'img' => 'experto2.png',
                'name' => 'Carolina Ibarra',
                'role' => [
                    'es' => 'Esp. Agrícola, INIA',
                    'en' => 'Agricultural Specialist, INIA',
                ],
                'sort_order' => 2,
            ],
            [
                'quote' => [
                    'es' => 'Evaluar estos lotes es un deleite. Mantienen una consistencia notable cosecha tras cosecha. El balance de sabores y la intensidad de sus perfiles aromáticos rozan la perfección.',
                    'en' => 'Evaluating these lots is a delight. They maintain remarkable consistency harvest after harvest. The flavor balance and intensity of their aromatic profiles border on perfection.',
                ],
                'img' => 'experto3.png',
                'name' => 'Jefer Guzmán',
                'role' => [
                    'es' => 'Catador Q Grader',
                    'en' => 'Q Grader Cupper',
                ],
                'sort_order' => 3,
            ],
        ];

        foreach ($testimonials as $data) {
            if (Testimonial::where('name', $data['name'])->exists()) {
                continue;
            }

            $testimonial = Testimonial::create([
                'quote' => $data['quote'],
                'name' => $data['name'],
                'role' => $data['role'],
                'sort_order' => $data['sort_order'],
                'is_active' => true,
            ]);

            $imagePath = public_path('images/' . $data['img']);

            if (is_file($imagePath)) {
                $testimonial->addMedia($imagePath)
                    ->preservingOriginal()
                    ->toMediaCollection('photo');
            }
        }
    }
}
