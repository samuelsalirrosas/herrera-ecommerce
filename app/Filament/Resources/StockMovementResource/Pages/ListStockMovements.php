<?php

namespace App\Filament\Resources\StockMovementResource\Pages;

use App\Filament\Resources\StockMovementResource;
use Filament\Resources\Pages\ListRecords;

class ListStockMovements extends ListRecords
{
    protected static string $resource = StockMovementResource::class;

    // Sin CreateAction: el ledger solo lo escribe StockService::adjust().
    protected function getHeaderActions(): array
    {
        return [];
    }
}
