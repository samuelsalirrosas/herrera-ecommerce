<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShippingZoneResource\Pages;
use App\Models\ShippingZone;
use App\Support\Ubigeo;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ShippingZoneResource extends Resource
{
    protected static ?string $model = ShippingZone::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Logística';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Zona de envío';

    protected static ?string $pluralModelLabel = 'Zonas de envío';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Zona')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('price')
                            ->label('Precio')
                            ->numeric()
                            ->required()
                            ->prefix('S/'),

                        TextInput::make('eta_text')
                            ->label('Tiempo estimado de entrega')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Toggle::make('active')
                            ->label('Activa')
                            ->default(true),

                        Toggle::make('is_default')
                            ->label('Zona por defecto')
                            ->helperText('Se usa cuando la dirección del cliente no coincide con ninguna ubicación de otra zona. Solo puede haber una zona por defecto -- marcar esta desmarca cualquier otra.'),
                    ])
                    ->columns(2),

                Section::make('Ubicaciones')
                    ->description('Departamentos/provincias/distritos que caen en esta zona. Si no eliges provincia, aplica a todo el departamento; si no eliges distrito, aplica a toda la provincia.')
                    ->schema([
                        Repeater::make('locations')
                            ->relationship()
                            ->label('')
                            ->defaultItems(0)
                            ->schema([
                                Select::make('departamento')
                                    ->label('Departamento')
                                    ->options(fn () => collect(Ubigeo::departamentos())->pluck('nombre', 'nombre'))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function (Set $set) {
                                        $set('provincia', null);
                                        $set('distrito', null);
                                    })
                                    ->columnSpan(1),

                                Select::make('provincia')
                                    ->label('Provincia (opcional)')
                                    ->options(fn (Get $get) => collect(Ubigeo::provinciasDeNombre($get('departamento')))->pluck('nombre', 'nombre'))
                                    ->searchable()
                                    ->live()
                                    ->disabled(fn (Get $get) => blank($get('departamento')))
                                    ->afterStateUpdated(fn (Set $set) => $set('distrito', null))
                                    ->columnSpan(1),

                                Select::make('distrito')
                                    ->label('Distrito (opcional)')
                                    ->options(fn (Get $get) => collect(Ubigeo::distritosDeNombre($get('provincia'), $get('departamento')))->pluck('nombre', 'nombre'))
                                    ->searchable()
                                    ->disabled(fn (Get $get) => blank($get('provincia')))
                                    ->columnSpan(1),
                            ])
                            ->columns(3)
                            ->addActionLabel('Agregar ubicación'),
                    ]),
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

                Tables\Columns\TextColumn::make('price')
                    ->label('Precio')
                    ->money('PEN')
                    ->sortable(),

                Tables\Columns\TextColumn::make('eta_text')
                    ->label('Tiempo estimado')
                    ->limit(50),

                Tables\Columns\IconColumn::make('active')
                    ->label('Activa')
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_default')
                    ->label('Por defecto')
                    ->boolean(),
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
            'index' => Pages\ListShippingZones::route('/'),
            'create' => Pages\CreateShippingZone::route('/create'),
            'edit' => Pages\EditShippingZone::route('/{record}/edit'),
        ];
    }
}
