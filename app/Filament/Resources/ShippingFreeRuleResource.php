<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShippingFreeRuleResource\Pages;
use App\Models\ShippingFreeRule;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ShippingFreeRuleResource extends Resource
{
    protected static ?string $model = ShippingFreeRule::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift';

    protected static ?string $navigationGroup = 'Logística';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Regla de envío gratis';

    protected static ?string $pluralModelLabel = 'Reglas de envío gratis';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Regla')
                    ->description('Se evalúan todas las reglas activas en el checkout: basta con que UNA se cumpla para liberar el envío del pedido completo (lógica OR).')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->helperText('Texto libre para identificar esta regla en el panel, ej. "Envío gratis por monto mínimo".')
                            ->required()
                            ->maxLength(255),

                        Select::make('type')
                            ->label('Tipo de regla')
                            ->options(ShippingFreeRule::TYPES)
                            ->required()
                            ->live(),

                        TextInput::make('value')
                            ->label('Monto mínimo de pedido')
                            ->numeric()
                            ->prefix('S/')
                            ->visible(fn (Get $get) => $get('type') === 'min_order_amount')
                            ->required(fn (Get $get) => $get('type') === 'min_order_amount')
                            ->dehydrated(fn (Get $get) => $get('type') === 'min_order_amount'),

                        Toggle::make('active')
                            ->label('Activa')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Tipo')
                    ->formatStateUsing(fn (string $state) => ShippingFreeRule::TYPES[$state] ?? $state)
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('value')
                    ->label('Valor')
                    ->money('PEN')
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\IconColumn::make('active')
                    ->label('Activa')
                    ->boolean(),
            ])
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
            'index' => Pages\ListShippingFreeRules::route('/'),
            'create' => Pages\CreateShippingFreeRule::route('/create'),
            'edit' => Pages\EditShippingFreeRule::route('/{record}/edit'),
        ];
    }
}
