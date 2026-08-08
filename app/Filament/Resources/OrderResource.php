<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Models\PaymentMethod;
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
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\Section as InfolistSection;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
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

    // Con esto, el título de las páginas Ver/Editar (y las migas de pan) muestra el
    // número de orden ("OR-123456") en vez del id numérico crudo.
    protected static ?string $recordTitleAttribute = 'number';

    /**
     * Opciones de estado, compartidas por el form de edición (Select), la tabla
     * (badge) y el infolist de la vista de detalle -- un solo lugar para no
     * desincronizar el label/orden de los 3 si el negocio agrega un estado.
     */
    protected static function statusOptions(): array
    {
        return [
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
        ];
    }

    protected static function statusColor(string $state): string
    {
        return match ($state) {
            'pending' => 'gray',
            'processing' => 'warning',
            'shipped' => 'info',
            'completed' => 'success',
            'cancelled' => 'danger',
        };
    }

    protected static function docTypeLabel(?string $state): ?string
    {
        return match ($state) {
            'DNI' => 'DNI',
            'RUC' => 'RUC',
            'PASAPORTE' => 'Pasaporte',
            default => $state,
        };
    }

    public static function form(Form $form): Form
    {
        // El pedido YA NO se edita libremente acá -- una vez creado, es de solo
        // lectura (ver infolist(), usado por ViewOrder) salvo su estado, que es lo
        // único que el admin necesita tocar para usar este módulo como tracker
        // (ej. marcarlo "En camino" cuando sale a reparto). Por eso, en la
        // operación 'edit' se sirve un schema reducido (solo número de referencia +
        // estado) en vez de reusar el form completo de abajo -- ESE se mantiene
        // nada más para 'create', que sigue existiendo para cargar pedidos
        // manuales (ej. tomados por WhatsApp/teléfono).
        if ($form->getOperation() === 'edit') {
            return $form
                ->schema([
                    Section::make('Actualizar Estado del Pedido')
                        ->description('El resto de los datos del pedido es de solo lectura -- usa el botón "Ver" para revisarlos.')
                        ->schema([
                            TextInput::make('number')
                                ->label('Número de Orden')
                                ->disabled(),

                            Select::make('status')
                                ->label('Estado')
                                ->options(self::statusOptions())
                                ->required()
                                ->native(false),
                        ])
                        ->columns(2),
                ]);
        }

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
                                    ->options(self::statusOptions())
                                    ->required()
                                    ->default('pending')
                                    ->native(false),

                                Select::make('payment_method')
                                    ->label('Método de Pago')
                                    // Se lee de PaymentMethod (Ventas > Métodos de pago) en vez de un
                                    // array fijo -- 'efectivo'/'paypal'/'tarjeta_debito' se mantienen como
                                    // fallback porque son valores legado que ya existen en pedidos viejos
                                    // pero nunca tuvieron un PaymentMethod real detrás.
                                    ->options(fn () => PaymentMethod::orderBy('sort_order')->pluck('name', 'code')
                                        ->union([
                                            'efectivo' => 'Efectivo',
                                            'paypal' => 'Paypal',
                                            'tarjeta_debito' => 'Tarjeta Débito',
                                        ])->toArray())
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

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                InfolistSection::make('Detalles del Pedido')
                    ->schema([
                        TextEntry::make('number')
                            ->label('Número de Orden'),

                        TextEntry::make('status')
                            ->label('Estado')
                            ->badge()
                            ->formatStateUsing(fn (string $state) => self::statusOptions()[$state] ?? $state)
                            ->color(fn (string $state) => self::statusColor($state)),

                        TextEntry::make('user.name')
                            ->label('Cliente'),

                        TextEntry::make('user.email')
                            ->label('Correo')
                            ->copyable(),

                        TextEntry::make('user.doc_type')
                            ->label('Tipo de Documento')
                            ->formatStateUsing(fn (?string $state) => self::docTypeLabel($state))
                            ->placeholder('—'),

                        TextEntry::make('user.doc_number')
                            ->label('N° de Documento')
                            ->copyable()
                            ->placeholder('—'),

                        TextEntry::make('user.phone')
                            ->label('Celular')
                            ->copyable()
                            ->placeholder('—'),

                        TextEntry::make('payment_method')
                            ->label('Método de Pago'),

                        TextEntry::make('notes')
                            ->label('Notas')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                InfolistSection::make('Productos')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('product.name')
                                    ->label('Producto'),

                                TextEntry::make('variant_name')
                                    ->label('Variante')
                                    ->placeholder('—'),

                                TextEntry::make('quantity')
                                    ->label('Cantidad'),

                                TextEntry::make('unit_price')
                                    ->label('Precio Unitario')
                                    ->money('PEN'),
                            ])
                            ->columns(4),
                    ]),

                InfolistSection::make('Resumen Financiero')
                    ->schema([
                        // Subtotal no es una columna real -- se calcula desde los
                        // "items" del pedido (mismo criterio que
                        // mis-pedidos.blade.php) para poder mostrar el desglose
                        // completo: Subtotal + Envío - Descuento cupón = Total.
                        TextEntry::make('subtotal')
                            ->label('Subtotal')
                            ->state(fn (Order $record) => $record->items->sum(
                                fn ($item) => $item->unit_price * $item->quantity
                            ))
                            ->money('PEN'),

                        TextEntry::make('shipping_price')
                            ->label('Costo de Envío')
                            ->money('PEN'),

                        TextEntry::make('coupon_code')
                            ->label('Cupón aplicado')
                            ->placeholder('—'),

                        TextEntry::make('discount_amount')
                            ->label('Descuento del cupón')
                            ->money('PEN')
                            ->color(fn (Order $record) => $record->discount_amount > 0 ? 'success' : null),

                        // "total_price" YA sale con el descuento del cupón restado
                        // -- se calcula y persiste una sola vez en
                        // Checkout::calcularTotal()/guardarPedido(), acá solo se
                        // lee, nunca se recalcula.
                        TextEntry::make('total_price')
                            ->label('Total a Pagar')
                            ->money('PEN')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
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

                Tables\Columns\TextColumn::make('user.doc_type')
                    ->label('Tipo Doc.')
                    ->formatStateUsing(fn (?string $state) => self::docTypeLabel($state))
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('user.doc_number')
                    ->label('N° Documento')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('user.phone')
                    ->label('Celular')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => self::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state) => self::statusColor($state)),

                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Pago')
                    ->sortable(),

                Tables\Columns\TextColumn::make('coupon_code')
                    ->label('Cupón')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('discount_amount')
                    ->label('Descuento')
                    // "—" en vez de "S/ 0.00" cuando no se usó cupón -- money()
                    // ignora el placeholder para el estado "0", así que hay que
                    // resolverlo a mano.
                    ->formatStateUsing(fn ($state) => $state > 0 ? 'S/ ' . number_format($state, 2) : '—')
                    ->toggleable(isToggledHiddenByDefault: true),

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
                Tables\Actions\ViewAction::make(),
                // Antes label('Estado') + icon('heroicon-o-arrow-path') (un ícono de
                // refresh, no de lápiz) -- se veía como una acción distinta a "editar" y
                // el admin no lo reconocía como el botón de Editar (mismo bug que ya
                // pasó en ProductResource: un EditAction sin la etiqueta/ícono esperado
                // se percibe como "no está el botón"). Etiqueta e ícono por defecto de
                // Filament, mismo criterio que ProductResource::table().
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
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}