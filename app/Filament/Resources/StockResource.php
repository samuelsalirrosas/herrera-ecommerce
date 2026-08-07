<?php

namespace App\Filament\Resources;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\StockResource\Pages;
use App\Models\PickupPoint;
use App\Models\Stock;
use App\Services\Inventory\StockService;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Inventario por producto/variante/punto de venta. Las filas son
 * estructurales (una por cada combinación, creadas por StockService) -- acá
 * NO se editan a mano, todo cambio pasa por la acción "Ajustar stock", que
 * queda registrada en el ledger (ver StockMovementResource). Ese mismo
 * form/acción se reutiliza en StocksRelationManager (tab de inventario del
 * producto) vía self::adjustStockAction().
 */
class StockResource extends Resource
{
    protected static ?string $model = Stock::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationGroup = 'Logística';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Inventario';

    protected static ?string $modelLabel = 'Stock';

    protected static ?string $pluralModelLabel = 'Inventario';

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    /**
     * Compartida por StockResource::table() y StocksRelationManager -- un
     * solo lugar para el modal de "Ajustar stock" (tipos de movimiento,
     * validaciones, llamada a StockService::adjust()).
     */
    public static function adjustStockAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('adjust')
            ->label('Ajustar stock')
            ->icon('heroicon-o-adjustments-horizontal')
            ->modalHeading(fn (Stock $record) => 'Ajustar stock — ' . static::rowLabel($record))
            ->form([
                Select::make('type')
                    ->label('Tipo de movimiento')
                    ->options([
                        'entrada' => 'Entrada (compra / reposición)',
                        'devolucion' => 'Devolución de cliente',
                        'merma' => 'Merma / pérdida',
                        'ajuste' => 'Ajuste por conteo físico',
                    ])
                    ->required()
                    ->native(false)
                    ->live(),

                TextInput::make('quantity')
                    ->label(fn (Get $get) => $get('type') === 'ajuste' ? 'Cantidad real contada' : 'Cantidad')
                    ->helperText(fn (Get $get) => $get('type') === 'ajuste'
                        ? 'El nuevo saldo exacto que arrojó el conteo físico -- el sistema calcula la diferencia.'
                        : null)
                    ->numeric()
                    ->required()
                    ->minValue(fn (Get $get) => $get('type') === 'ajuste' ? 0 : 1),

                Textarea::make('reason')
                    ->label('Motivo')
                    ->required(fn (Get $get) => in_array($get('type'), ['merma', 'ajuste']))
                    ->helperText('Requerido en merma y ajuste -- queda guardado en el historial de movimientos.')
                    ->columnSpanFull(),
            ])
            ->action(function (Stock $record, array $data) {
                $delta = match ($data['type']) {
                    'entrada', 'devolucion' => (int) $data['quantity'],
                    'merma' => -(int) $data['quantity'],
                    'ajuste' => (int) $data['quantity'] - $record->quantity,
                };

                try {
                    app(StockService::class)->adjust(
                        product: $record->product,
                        pickupPoint: $record->pickupPoint,
                        variantName: $record->variant_name,
                        delta: $delta,
                        type: $data['type'],
                        reason: $data['reason'] ?? null,
                        userId: auth('admin')->id(),
                    );

                    Notification::make()
                        ->success()
                        ->title('Stock actualizado')
                        ->send();
                } catch (InsufficientStockException $e) {
                    Notification::make()
                        ->danger()
                        ->title('No se pudo ajustar el stock')
                        ->body($e->getMessage())
                        ->send();
                }
            });
    }

    protected static function rowLabel(Stock $record): string
    {
        $variante = $record->variant_name !== '' ? " ({$record->variant_name})" : '';

        return $record->product->getTranslation('name', 'es') . $variante;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('product.image')
                    ->label('')
                    ->size(40),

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
                    ->label('Umbral mínimo')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('quantity')
            ->filters([
                Tables\Filters\SelectFilter::make('pickup_point_id')
                    ->label('Punto de venta')
                    ->options(fn () => PickupPoint::pluck('name', 'id')),

                Tables\Filters\SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        'agotado' => 'Agotado',
                        'bajo' => 'Stock bajo',
                    ])
                    ->query(function (Builder $query, array $data) {
                        return match ($data['value'] ?? null) {
                            'agotado' => $query->where('quantity', '<=', 0),
                            'bajo' => $query->lowStock(),
                            default => $query,
                        };
                    }),
            ])
            ->actions([
                static::adjustStockAction(),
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
            'index' => Pages\ListStocks::route('/'),
        ];
    }
}
