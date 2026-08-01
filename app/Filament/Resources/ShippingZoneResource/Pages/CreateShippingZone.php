<?php

namespace App\Filament\Resources\ShippingZoneResource\Pages;

use App\Filament\Resources\ShippingZoneResource;
use App\Filament\Resources\ShippingZoneResource\Concerns\GuardsAgainstDuplicateLocations;
use Filament\Resources\Pages\CreateRecord;

class CreateShippingZone extends CreateRecord
{
    use GuardsAgainstDuplicateLocations;

    protected static string $resource = ShippingZoneResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // El Repeater 'locations' usa ->relationship(), que Filament marca como
        // dehydrated(false) -- no llega dentro de $data, solo en el raw state.
        $this->haltIfLocationsDuplicated($this->form->getRawState()['locations'] ?? [], ignoreZoneId: null);

        return $data;
    }
}
