<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages;
use App\Models\Coupon;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Cupón';

    protected static ?string $pluralModelLabel = 'Cupones';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Cupón')
                    ->schema([
                        TextInput::make('code')
                            ->label('Código')
                            ->helperText('Solo mayúsculas (A-Z) y números (0-9) -- sin espacios, tildes, símbolos ni emojis.')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (?string $state, callable $set) => $set('code', Coupon::normalizeCode((string) $state)))
                            ->rule('regex:/^[A-Z0-9]+$/')
                            ->validationMessages([
                                'regex' => 'El código solo puede tener mayúsculas (A-Z) y números (0-9), sin espacios ni símbolos.',
                            ])
                            ->dehydrateStateUsing(fn (?string $state) => Coupon::normalizeCode((string) $state)),

                        Select::make('type')
                            ->label('Tipo de descuento')
                            ->options(Coupon::TYPES)
                            ->required()
                            ->live(),

                        TextInput::make('value')
                            ->label(fn (Get $get) => $get('type') === 'percentage' ? 'Porcentaje de descuento' : 'Monto de descuento')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(fn (Get $get) => $get('type') === 'percentage' ? 100 : null)
                            ->suffix(fn (Get $get) => $get('type') === 'percentage' ? '%' : null)
                            ->prefix(fn (Get $get) => $get('type') === 'fixed' ? 'S/' : null)
                            ->required(),

                        TextInput::make('min_order_amount')
                            ->label('Pedido mínimo (opcional)')
                            ->helperText('Subtotal mínimo del carrito para poder usar este cupón. Déjalo vacío si no aplica.')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('S/'),

                        TextInput::make('usage_limit')
                            ->label('Límite de usos (opcional)')
                            ->helperText('Cantidad máxima de pedidos en los que se puede usar este cupón. Déjalo vacío para uso ilimitado.')
                            ->numeric()
                            ->minValue(1),

                        DateTimePicker::make('starts_at')
                            ->label('Vigente desde (opcional)'),

                        DateTimePicker::make('expires_at')
                            ->label('Vigente hasta (opcional)'),

                        Toggle::make('active')
                            ->label('Activo')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state) => Coupon::TYPES[$state] ?? $state)
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('value')
                    ->label('Valor')
                    ->formatStateUsing(fn (Coupon $record) => $record->type === 'percentage'
                        ? number_format((float) $record->value, 0) . '%'
                        : 'S/ ' . number_format((float) $record->value, 2))
                    ->sortable(),

                Tables\Columns\TextColumn::make('min_order_amount')
                    ->label('Pedido mínimo')
                    ->money('PEN')
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\TextColumn::make('times_used')
                    ->label('Usos')
                    ->formatStateUsing(fn (Coupon $record) => $record->usage_limit ? "{$record->times_used} / {$record->usage_limit}" : (string) $record->times_used)
                    ->sortable(),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Vence')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\IconColumn::make('active')
                    ->label('Activo')
                    ->boolean(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCoupons::route('/'),
            'create' => Pages\CreateCoupon::route('/create'),
            'edit' => Pages\EditCoupon::route('/{record}/edit'),
        ];
    }
}
