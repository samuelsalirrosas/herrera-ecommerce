<?php

namespace App\Filament\Resources\StockResource\Pages;

use App\Filament\Resources\StockResource;
use Filament\Resources\Pages\ListRecords;

class ListStocks extends ListRecords
{
    protected static string $resource = StockResource::class;

    // Sin CreateAction: las filas de stock son estructurales, las crea
    // StockService (una por producto/variante × punto de venta) -- ver
    // StockResource::canCreate().
    protected function getHeaderActions(): array
    {
        return [];
    }
}
