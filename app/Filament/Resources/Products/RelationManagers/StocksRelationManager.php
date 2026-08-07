<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Resources\StockResource;
use App\Models\Stock;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Tab "Inventario" directo en la ficha del producto -- mismo listado/acción
 * que StockResource (ver StockResource::adjustStockAction()), pero ya
 * filtrado a este producto, así el admin no tiene que salir a buscarlo en
 * el módulo de Inventario aparte.
 */
class StocksRelationManager extends RelationManager
{
    protected static string $relationship = 'stocks';

    protected static ?string $title = 'Inventario';

    protected static ?string $icon = 'heroicon-o-archive-box';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('variant_name')
                    ->label('Variante')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('pickupPoint.name')
                    ->label('Punto de venta')
                    ->sortable(),

                Tables\Columns\TextColumn::make('quantity')
                    ->label('Cantidad')
                    ->badge()
                    ->color(fn (Stock $record) => match (true) {
                        $record->quantity <= 0 => 'danger',
                        $record->isLowStock() => 'warning',
                        default => 'success',
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('low_stock_threshold')
                    ->label('Umbral mínimo'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('quantity')
            ->headerActions([])
            ->actions([
                StockResource::adjustStockAction(),
            ])
            ->bulkActions([]);
    }
}
