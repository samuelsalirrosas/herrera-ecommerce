<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ShippingZoneLocation::class);
    }

    protected static function booted(): void
    {
        // Exclusividad de is_default, igual que Address::es_favorita: al guardar una
        // zona marcada como default, se desmarcan las demás.
        static::saved(function (self $zone) {
            if ($zone->is_default) {
                static::where('id', '!=', $zone->id)->update(['is_default' => false]);
            }
        });
    }

    /**
     * Resuelve la zona de envío para una dirección, probando primero el match más
     * específico (departamento+provincia+distrito) y ampliando hasta llegar a solo
     * departamento; si ninguna ubicación matchea, cae a la zona marcada is_default.
     */
    public static function resolverPara(?string $departamento, ?string $provincia, ?string $distrito): ?self
    {
        $intentos = [
            ['departamento' => $departamento, 'provincia' => $provincia, 'distrito' => $distrito],
            ['departamento' => $departamento, 'provincia' => $provincia, 'distrito' => null],
            ['departamento' => $departamento, 'provincia' => null, 'distrito' => null],
        ];

        foreach ($intentos as $filtro) {
            if (! $filtro['departamento']) {
                continue;
            }

            $zone = static::where('active', true)
                ->whereHas('locations', function ($query) use ($filtro) {
                    $query->where('departamento', $filtro['departamento'])
                        ->where('provincia', $filtro['provincia'])
                        ->where('distrito', $filtro['distrito']);
                })
                ->first();

            if ($zone) {
                return $zone;
            }
        }

        return static::where('active', true)->where('is_default', true)->first();
    }
}
