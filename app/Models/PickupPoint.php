<?php

namespace App\Models;

use App\Services\Inventory\StockService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PickupPoint extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_default' => 'boolean',
            'is_headquarters' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    protected static function booted(): void
    {
        // Exclusividad de is_default, mismo patrón que ShippingZone/Address::es_favorita.
        static::saved(function (self $point) {
            if ($point->is_default) {
                static::where('id', '!=', $point->id)->update(['is_default' => false]);
            }

            // is_headquarters es un concepto distinto de is_default (sede central
            // a destacar en el mapa vs. punto sugerido en checkout), pero mismo
            // patrón de exclusividad: solo puede haber una sede central.
            if ($point->is_headquarters) {
                static::where('id', '!=', $point->id)->update(['is_headquarters' => false]);
            }

            // Crea (sin pisar) las filas de stock en 0 para este punto × cada
            // producto/variante existente -- solo si queda activo, un punto
            // inactivo no necesita inventario propio todavía. Ver
            // StockService::initializeForPickupPoint().
            if ($point->active) {
                app(StockService::class)->initializeForPickupPoint($point);
            }
        });
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Busca un punto de retiro que realmente cubra esta dirección (match por
     * departamento+provincia+distrito, ampliando hasta solo departamento) -- SIN
     * caer al punto is_default. Null si la dirección no corresponde a ningún punto
     * real (ej. un distrito de Cajamarca cuando solo hay puntos en Lima/Huánuco/
     * Ica/Junín); en ese caso no tiene sentido recomendar el punto por defecto
     * como si fuera cercano.
     */
    public static function resolverExactoPara(?string $departamento, ?string $provincia, ?string $distrito): ?self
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

            $point = static::where('active', true)
                ->where('departamento', $filtro['departamento'])
                ->where('provincia', $filtro['provincia'])
                ->where('distrito', $filtro['distrito'])
                ->first();

            if ($point) {
                return $point;
            }
        }

        return null;
    }

    /**
     * Igual que resolverExactoPara(), pero si no hay match real cae al punto
     * is_default -- para cuando de todas formas hay que mostrar/ofrecer ALGÚN
     * punto de retiro en el selector. Mismo algoritmo que ShippingZone::resolverPara().
     */
    public static function resolverPara(?string $departamento, ?string $provincia, ?string $distrito): ?self
    {
        return static::resolverExactoPara($departamento, $provincia, $distrito)
            ?? static::where('active', true)->where('is_default', true)->first();
    }

    /**
     * La sede marcada is_headquarters (fallback is_default si ninguna lo
     * está) -- antes vivía inline dentro de StockService::resolveLocation(),
     * ahora también la usa StockService::resolveFallbackLocation() (retiro
     * cae acá cuando la sucursal elegida no tiene stock suficiente), así que
     * sube a un solo lugar en vez de repetir la misma consulta dos veces.
     */
    public static function headquarters(): ?self
    {
        return static::where('active', true)->where('is_headquarters', true)->first()
            ?? static::where('active', true)->where('is_default', true)->first();
    }
}
