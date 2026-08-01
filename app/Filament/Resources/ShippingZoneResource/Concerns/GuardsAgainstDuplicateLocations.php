<?php

namespace App\Filament\Resources\ShippingZoneResource\Concerns;

use App\Models\ShippingZoneLocation;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

trait GuardsAgainstDuplicateLocations
{
    /**
     * Una misma ubicación (departamento+provincia+distrito exactos) no puede estar
     * asignada a dos zonas de envío distintas a la vez -- ambiguaría la resolución
     * de zona en el checkout. $ignoreZoneId excluye la propia zona en edición.
     */
    protected function haltIfLocationsDuplicated(array $locations, ?int $ignoreZoneId): void
    {
        foreach ($locations as $location) {
            $departamento = $location['departamento'] ?? null;

            if (! $departamento) {
                continue;
            }

            $provincia = $location['provincia'] ?? null;
            $distrito = $location['distrito'] ?? null;

            $existe = ShippingZoneLocation::query()
                ->where('departamento', $departamento)
                ->where('provincia', $provincia)
                ->where('distrito', $distrito)
                ->when($ignoreZoneId, fn ($query) => $query->where('shipping_zone_id', '!=', $ignoreZoneId))
                ->exists();

            if ($existe) {
                $etiqueta = collect([$departamento, $provincia, $distrito])->filter()->implode(' / ');

                Notification::make()
                    ->danger()
                    ->title('Ubicación duplicada')
                    ->body("\"{$etiqueta}\" ya está asignada a otra zona de envío.")
                    ->send();

                throw new Halt();
            }
        }
    }
}
