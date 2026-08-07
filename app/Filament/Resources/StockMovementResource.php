<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockMovementResource\Pages;
use App\Models\PickupPoint;
use App\Models\StockMovement;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Form;
use Filament\Infolists\Components\Section as InfolistSection;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ledger de inventario, de solo lectura -- cada fila la escribe
 * StockService::adjust() (ver Stock/StockMovement), nunca se crea/edita/
 * borra desde acá. Es el historial de auditoría: qué pasó, cuándo, por qué,
 * y quién/qué pedido lo originó.
 */
class StockMovementResource extends Resource
{
    protected static ?string $model = StockMovement::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Logística';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Movimientos de Inventario';

    protected static ?string $modelLabel = 'Movimiento de inventario';

    protected static ?string $pluralModelLabel = 'Movimientos de inventario';

    protected static function typeLabel(string $type): string
    {
        return match ($type) {
            'entrada' => 'Entrada',
            'devolucion' => 'Devolución',
            'merma' => 'Merma',
            'ajuste' => 'Ajuste',
            'salida_venta' => 'Venta',
            'cancelacion' => 'Cancelación',
            default => $type,
        };
    }

    protected static function typeColor(string $type): string
    {
        return match ($type) {
            'entrada', 'devolucion', 'cancelacion' => 'success',
            'salida_venta' => 'gray',
            'merma' => 'danger',
            'ajuste' => 'warning',
            default => 'gray',
        };
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                InfolistSection::make('Movimiento')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Fecha')
                            ->dateTime(),

                        TextEntry::make('type')
                            ->label('Tipo')
                            ->badge()
                            ->formatStateUsing(fn (string $state) => self::typeLabel($state))
                            ->color(fn (string $state) => self::typeColor($state)),

                        TextEntry::make('product.name')
                            ->label('Producto'),

                        TextEntry::make('variant_name')
                            ->label('Variante')
                            ->placeholder('—'),

                        TextEntry::make('pickupPoint.name')
                            ->label('Punto de venta'),

                        TextEntry::make('quantity_change')
                            ->label('Cambio')
                            ->formatStateUsing(fn (int $state) => ($state > 0 ? '+' : '') . $state)
                            ->color(fn (int $state) => $state >= 0 ? 'success' : 'danger'),

                        TextEntry::make('quantity_after')
                            ->label('Saldo resultante'),

                        TextEntry::make('order.number')
                            ->label('Pedido')
                            ->placeholder('—')
                            ->url(fn (StockMovement $record) => $record->order_id
                                ? OrderResource::getUrl('view', ['record' => $record->order_id])
                                : null),

                        TextEntry::make('user.name')
                            ->label('Usuario')
                            ->placeholder('—'),

                        TextEntry::make('reason')
                            ->label('Motivo')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('product.name')
                    ->label('Producto')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('variant_name')
                    ->label('Variante')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('pickupPoint.name')
                    ->label('Punto de venta'),

                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => self::typeLabel($state))
                    ->color(fn (string $state) => self::typeColor($state)),

                Tables\Columns\TextColumn::make('quantity_change')
                    ->label('Cambio')
                    ->formatStateUsing(fn (int $state) => ($state > 0 ? '+' : '') . $state)
                    ->color(fn (int $state) => $state >= 0 ? 'success' : 'danger'),

                Tables\Columns\TextColumn::make('quantity_after')
                    ->label('Saldo resultante'),

                Tables\Columns\TextColumn::make('order.number')
                    ->label('Pedido')
                    ->placeholder('—')
                    ->url(fn (StockMovement $record) => $record->order_id
                        ? OrderResource::getUrl('view', ['record' => $record->order_id])
                        : null),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Usuario')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('reason')
                    ->label('Motivo')
                    ->placeholder('—')
                    ->limit(40)
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('pickup_point_id')
                    ->label('Punto de venta')
                    ->options(fn () => PickupPoint::pluck('name', 'id')),

                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipo')
                    ->options([
                        'entrada' => 'Entrada',
                        'devolucion' => 'Devolución',
                        'merma' => 'Merma',
                        'ajuste' => 'Ajuste',
                        'salida_venta' => 'Venta',
                        'cancelacion' => 'Cancelación',
                    ]),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        DatePicker::make('desde'),
                        DatePicker::make('hasta'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['desde'] ?? null, fn ($q, $desde) => $q->whereDate('created_at', '>=', $desde))
                            ->when($data['hasta'] ?? null, fn ($q, $hasta) => $q->whereDate('created_at', '<=', $hasta));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockMovements::route('/'),
            'view' => Pages\ViewStockMovement::route('/{record}'),
        ];
    }
}
