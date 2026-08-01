<?php

namespace App\Filament\Resources\ShippingFreeRuleResource\Pages;

use App\Filament\Resources\ShippingFreeRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditShippingFreeRule extends EditRecord
{
    protected static string $resource = ShippingFreeRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // El campo "value" queda oculto (dehydrated(false)) cuando el tipo no es
        // min_order_amount -- sin esto, un cambio de tipo dejaría el valor viejo
        // guardado en BD aunque ya no se use ni se muestre.
        if (($data['type'] ?? null) !== 'min_order_amount') {
            $data['value'] = null;
        }

        return $data;
    }
}
