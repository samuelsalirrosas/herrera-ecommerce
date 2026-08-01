<?php

namespace App\Filament\Resources\ShippingZoneResource\Pages;

use App\Filament\Resources\ShippingZoneResource;
use App\Filament\Resources\ShippingZoneResource\Concerns\GuardsAgainstDuplicateLocations;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditShippingZone extends EditRecord
{
    use GuardsAgainstDuplicateLocations;

    protected static string $resource = ShippingZoneResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // El Repeater 'locations' usa ->relationship(), que Filament marca como
        // dehydrated(false) -- no llega dentro de $data, solo en el raw state.
        $this->haltIfLocationsDuplicated($this->form->getRawState()['locations'] ?? [], ignoreZoneId: $this->record->id);

        return $data;
    }
}
