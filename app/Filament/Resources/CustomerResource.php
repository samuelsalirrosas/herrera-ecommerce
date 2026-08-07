<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CustomerResource\Pages;
use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Clientes';

    protected static ?string $modelLabel = 'Cliente';

    protected static ?string $pluralModelLabel = 'Clientes';

    protected static ?string $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 2;

    // Catálogo de solo lectura: los datos los ingresa el propio cliente al
    // registrarse o loguearse con Google, el panel admin no debe modificarlos.
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('is_admin', false)
            ->withCount('orders');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Información Personal')
                    ->schema([
                        ImageEntry::make('avatar')
                            ->label('')
                            ->circular()
                            ->defaultImageUrl(fn (User $record) => 'https://ui-avatars.com/api/?name=' . urlencode($record->name)),

                        TextEntry::make('name')
                            ->label('Nombre'),

                        TextEntry::make('email')
                            ->label('Correo')
                            ->copyable(),

                        TextEntry::make('phone')
                            ->label('Teléfono')
                            ->placeholder('—'),

                        TextEntry::make('doc_type')
                            ->label('Tipo de Documento')
                            ->formatStateUsing(fn (?string $state) => match ($state) {
                                'DNI' => 'DNI',
                                'RUC' => 'RUC',
                                'PASAPORTE' => 'Pasaporte',
                                default => $state,
                            })
                            ->placeholder('—'),

                        TextEntry::make('doc_number')
                            ->label('N° de Documento')
                            ->copyable()
                            ->placeholder('—'),

                        TextEntry::make('birth_date')
                            ->label('Fecha de Nacimiento')
                            ->date()
                            ->placeholder('—'),

                        TextEntry::make('orders_count')
                            ->label('Pedidos realizados')
                            ->state(fn (User $record) => $record->orders()->count()),
                    ])
                    ->columns(2),

                Section::make('Registro')
                    ->schema([
                        TextEntry::make('signup_source')
                            ->label('Se registró con')
                            ->state(fn (User $record) => $record->google_id ? 'Google' : 'Correo y contraseña')
                            ->badge()
                            ->color(fn (User $record) => $record->google_id ? 'success' : 'gray'),

                        IconEntry::make('email_verified_at')
                            ->label('Correo verificado')
                            ->boolean()
                            ->state(fn (User $record) => $record->email_verified_at !== null),

                        IconEntry::make('onboarding_completed_at')
                            ->label('Onboarding completado')
                            ->boolean()
                            ->state(fn (User $record) => $record->onboarding_completed_at !== null),

                        TextEntry::make('created_at')
                            ->label('Fecha de registro')
                            ->dateTime(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (User $record) => 'https://ui-avatars.com/api/?name=' . urlencode($record->name)),

                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('phone')
                    ->label('Teléfono')
                    ->placeholder('—'),

                TextColumn::make('doc_type')
                    ->label('Tipo Doc.')
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'DNI' => 'DNI',
                        'RUC' => 'RUC',
                        'PASAPORTE' => 'Pasaporte',
                        default => $state,
                    })
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('doc_number')
                    ->label('N° Documento')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('google_id')
                    ->label('Registro')
                    ->badge()
                    ->state(fn (User $record) => $record->google_id ? 'Google' : 'Correo')
                    ->color(fn (User $record) => $record->google_id ? 'success' : 'gray'),

                IconColumn::make('email_verified_at')
                    ->label('Verificado')
                    ->boolean()
                    ->state(fn (User $record) => $record->email_verified_at !== null),

                TextColumn::make('orders_count')
                    ->label('Pedidos')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\Filter::make('google')
                    ->label('Registrado con Google')
                    ->query(fn (Builder $query) => $query->whereNotNull('google_id')),

                Tables\Filters\TernaryFilter::make('email_verified_at')
                    ->label('Correo Verificado')
                    ->nullable(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'view' => Pages\ViewCustomer::route('/{record}'),
        ];
    }
}
