<?php

namespace App\Filament\Resources\ShippingFreeRuleResource\Pages;

use App\Filament\Resources\ShippingFreeRuleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateShippingFreeRule extends CreateRecord
{
    protected static string $resource = ShippingFreeRuleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['type'] ?? null) !== 'min_order_amount') {
            $data['value'] = null;
        }

        return $data;
    }
}
