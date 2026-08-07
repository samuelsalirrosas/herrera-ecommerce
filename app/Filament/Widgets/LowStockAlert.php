<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\StockResource;
use App\Models\Stock;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

/**
 * Dashboard: qué reponer primero -- filas de stock en o por debajo de su
 * propio umbral (ver Stock::scopeLowStock()), las más urgentes (menos
 * cantidad) arriba. Autodescubierto por AdminPanelProvider::discoverWidgets(),
 * mismo mecanismo que ya registra StatsOverview.
 */
class LowStockAlert extends BaseWidget
{
    protected static ?string $heading = 'Stock bajo';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(Stock::query()->lowStock()->with(['product', 'pickupPoint']))
            ->columns([
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Producto')
                    ->searchable(),

                Tables\Columns\TextColumn::make('variant_name')
                    ->label('Variante')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('pickupPoint.name')
                    ->label('Punto de venta'),

                Tables\Columns\TextColumn::make('quantity')
                    ->label('Cantidad')
                    ->badge()
                    ->color(fn (Stock $record) => $record->quantity <= 0 ? 'danger' : 'warning'),

                Tables\Columns\TextColumn::make('low_stock_threshold')
                    ->label('Umbral'),
            ])
            ->defaultSort('quantity')
            ->actions([
                StockResource::adjustStockAction(),
            ])
            ->paginated([5, 10, 25]);
    }
}
