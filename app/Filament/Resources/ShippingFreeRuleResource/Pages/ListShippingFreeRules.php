<?php

namespace App\Filament\Resources\ShippingFreeRuleResource\Pages;

use App\Filament\Resources\ShippingFreeRuleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListShippingFreeRules extends ListRecords
{
    protected static string $resource = ShippingFreeRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
