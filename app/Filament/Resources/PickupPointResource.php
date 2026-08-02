<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PickupPointResource\Pages;
use App\Models\PickupPoint;
use App\Support\Ubigeo;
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

class PickupPointResource extends Resource
{
    protected static ?string $model = PickupPoint::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'Logística';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Punto de retiro';

    protected static ?string $pluralModelLabel = 'Puntos de retiro';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Punto de retiro')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('address')
                            ->label('Dirección')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        TextInput::make('schedule_text')
                            ->label('Horario')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('dias_disponibilidad')
                            ->label('Días hábiles para tener el pedido listo')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(1),

                        TextInput::make('lat')
                            ->label('Latitud')
                            ->numeric()
                            ->step(0.0000001)
                            ->minValue(-90)
                            ->maxValue(90)
                            ->helperText('Para ubicar el punto en el mapa de /contactanos.'),

                        TextInput::make('lng')
                            ->label('Longitud')
                            ->numeric()
                            ->step(0.0000001)
                            ->minValue(-180)
                            ->maxValue(180),

                        Toggle::make('active')
                            ->label('Activo')
                            ->default(true),

                        Toggle::make('is_default')
                            ->label('Punto por defecto')
                            ->helperText('Se sugiere cuando la dirección del cliente no coincide con ningún otro punto. Solo puede haber uno por defecto -- marcar este desmarca cualquier otro.'),

                        Toggle::make('is_headquarters')
                            ->label('Sede central')
                            ->helperText('Se destaca con un ícono distinto en el mapa de /contactanos. Solo puede haber una sede central -- marcar esta desmarca cualquier otra.'),
                    ])
                    ->columns(2),

                Section::make('Ubicación que cubre')
                    ->description('Departamento obligatorio; si no eliges provincia, este punto se sugiere para todo el departamento. Si no eliges distrito, se sugiere para toda la provincia.')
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
                            }),

                        Select::make('provincia')
                            ->label('Provincia (opcional)')
                            ->options(fn (Get $get) => collect(Ubigeo::provinciasDeNombre($get('departamento')))->pluck('nombre', 'nombre'))
                            ->searchable()
                            ->live()
                            ->disabled(fn (Get $get) => blank($get('departamento')))
                            ->afterStateUpdated(fn (Set $set) => $set('distrito', null)),

                        Select::make('distrito')
                            ->label('Distrito (opcional)')
                            ->options(fn (Get $get) => collect(Ubigeo::distritosDeNombre($get('provincia'), $get('departamento')))->pluck('nombre', 'nombre'))
                            ->searchable()
                            ->disabled(fn (Get $get) => blank($get('provincia'))),
                    ])
                    ->columns(3),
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

                Tables\Columns\TextColumn::make('address')
                    ->label('Dirección')
                    ->limit(40),

                Tables\Columns\TextColumn::make('ubicacion')
                    ->label('Ubicación')
                    ->state(fn (PickupPoint $record) => collect([$record->distrito, $record->provincia, $record->departamento])->filter()->implode(' / ')),

                Tables\Columns\IconColumn::make('active')
                    ->label('Activo')
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_default')
                    ->label('Por defecto')
                    ->boolean(),

                Tables\Columns\IconColumn::make('is_headquarters')
                    ->label('Sede central')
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
            'index' => Pages\ListPickupPoints::route('/'),
            'create' => Pages\CreatePickupPoint::route('/create'),
            'edit' => Pages\EditPickupPoint::route('/{record}/edit'),
        ];
    }
}
