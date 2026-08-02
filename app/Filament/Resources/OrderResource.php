<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get; // <--- Nuevo: Para leer valores
use Filament\Forms\Set; // <--- Nuevo: Para escribir valores
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    
    protected static ?string $navigationGroup = 'Ventas';
    
    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Pedido';

    protected static ?string $pluralModelLabel = 'Pedidos';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Group::make()
                    ->schema([
                        Section::make('Detalles del Pedido')
                            ->schema([
                                TextInput::make('number')
                                    ->label('Número de Orden')
                                    ->default('OR-' . random_int(100000, 999999))
                                    ->disabled()
                                    ->dehydrated()
                                    ->required()
                                    ->maxLength(32)
                                    ->unique(Order::class, 'number', ignoreRecord: true),

                                Select::make('user_id')
                                    ->label('Cliente')
                                    ->relationship('user', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required(),

                                Select::make('status')
                                    ->label('Estado')
                                    ->options([
                                        // Alineado al tracker del Step 4 del checkout (En revisión/En
                                        // preparación/En camino/Entregado): 'processing' y 'completed'
                                        // mantienen su valor interno (solo cambia el label), y se agrega
                                        // 'shipped' como estado nuevo -- antes no existía un paso
                                        // intermedio entre "en preparación" y "entregado".
                                        'pending' => 'En revisión',
                                        'processing' => 'En preparación',
                                        'shipped' => 'En camino',
                                        'completed' => 'Entregado',
                                        'cancelled' => 'Cancelado',
                                    ])
                                    ->required()
                                    ->default('pending')
                                    ->native(false),
                                
                                Select::make('payment_method')
                                    ->label('Método de Pago')
                                    ->options([
                                        'efectivo' => 'Efectivo',
                                        'paypal' => 'Paypal',
                                        'plin' => 'Plin',
                                        'tarjeta_debito' => 'Tarjeta Débito',
                                        'yape' => 'Yape',
                                    ])
                                    ->searchable()
                                    ->required(),

                                Textarea::make('notes')
                                    ->label('Notas')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        Section::make('Productos')
                            ->schema([
                                Repeater::make('items')
                                    ->relationship()
                                    ->schema([
                                        Select::make('product_id')
                                            ->label('Producto')
                                            ->relationship('product', 'name')
                                            ->required()
                                            ->searchable()
                                            ->preload()
                                            ->columnSpan(2)
                                            ->reactive() // Escucha cambios
                                            ->afterStateUpdated(fn ($state, Set $set, Get $get) => 
                                                $set('unit_price', Product::find($state)?->price ?? 0)
                                            )
                                            // Cuando se elige producto, recalculamos totales
                                            ->afterStateUpdated(fn (Get $get, Set $set) => self::updateTotals($get, $set)),

                                        TextInput::make('quantity')
                                            ->label('Cantidad')
                                            ->numeric()
                                            ->default(1)
                                            ->required()
                                            ->columnSpan(1)
                                            ->live(onBlur: true) // Se actualiza al salir del campo
                                            ->afterStateUpdated(fn (Get $get, Set $set) => self::updateTotals($get, $set)),

                                        TextInput::make('unit_price')
                                            ->label('Precio Unitario')
                                            ->numeric()
                                            ->required()
                                            ->prefix('S/')
                                            ->columnSpan(1)
                                            ->live(onBlur: true) // Se actualiza al salir del campo
                                            ->afterStateUpdated(fn (Get $get, Set $set) => self::updateTotals($get, $set)),
                                    ])
                                    ->columns(4)
                                    ->defaultItems(1)
                                    ->addActionLabel('Agregar Producto'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Group::make()
                    ->schema([
                        Section::make('Resumen Financiero')
                            ->schema([
                                TextInput::make('shipping_price')
                                    ->label('Costo de Envío')
                                    ->numeric()
                                    ->default(0)
                                    ->prefix('S/')
                                    ->live(onBlur: true) // Si cambia el envío, recalculamos
                                    ->afterStateUpdated(fn (Get $get, Set $set) => self::updateTotals($get, $set)),

                                TextInput::make('total_price')
                                    ->label('Total a Pagar')
                                    ->numeric()
                                    ->required()
                                    ->prefix('S/')
                                    ->disabled() // Bloqueado para el usuario
                                    ->dehydrated() // Pero se envía al guardar
                                    ->helperText('Se calcula automáticamente.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    // Esta es la MAGIA: Función que calcula todo
    public static function updateTotals(Get $get, Set $set): void
    {
        // 1. Obtenemos los items del repeater
        $items = $get('items');
        
        // 2. Si no es un array (está vacío), paramos
        if (!is_array($items)) {
            return;
        }

        $subtotal = 0;

        // 3. Recorremos cada item para sumar (Cantidad * Precio)
        foreach ($items as $item) {
            $quantity =  (float) ($item['quantity'] ?? 0);
            $price =  (float) ($item['unit_price'] ?? 0);
            
            $subtotal += $quantity * $price;
        }

        // 4. Sumamos el envío
        $shipping = (float) ($get('shipping_price') ?? 0);

        // 5. Escribimos el resultado en el campo total_price
        $set('total_price', number_format($subtotal + $shipping, 2, '.', ''));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Orden')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'gray',
                        'processing' => 'warning',
                        'shipped' => 'info',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                    }),
                
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Pago')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_price')
                    ->label('Total')
                    ->money('PEN')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}