<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    // El pedido en sí es de solo lectura desde acá (ver OrderResource::infolist()) --
    // "Estado" es la única acción de escritura disponible, y abre el form reducido
    // de OrderResource::form() (operación 'edit'), que solo tiene el Select de
    // estado.
    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->label('Estado')
                ->icon('heroicon-o-arrow-path'),
        ];
    }
}
