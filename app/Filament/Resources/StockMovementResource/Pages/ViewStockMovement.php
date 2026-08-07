<?php

namespace App\Filament\Resources\StockMovementResource\Pages;

use App\Filament\Resources\StockMovementResource;
use Filament\Resources\Pages\ViewRecord;

class ViewStockMovement extends ViewRecord
{
    protected static string $resource = StockMovementResource::class;

    // Sin EditAction: un movimiento del ledger es inmutable (ver
    // StockMovement::booted()), esta página es 100% de lectura.
    protected function getHeaderActions(): array
    {
        return [];
    }
}
