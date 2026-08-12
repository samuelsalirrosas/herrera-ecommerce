<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Testimonial;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?string $navigationGroup = 'Contenido';

    protected static ?string $modelLabel = 'Recomendación';

    protected static ?string $pluralModelLabel = 'Recomendaciones';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Recomendación')
                    ->description('Se muestra en el Home, sección "Lo que dicen los expertos".')
                    ->schema([
                        Textarea::make('quote.es')
                            ->label('Cita (Español)')
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull(),

                        Textarea::make('quote.en')
                            ->label('Quote (English)')
                            ->maxLength(500)
                            ->helperText('Opcional. Si la dejas vacía, se usará el texto en español.')
                            ->columnSpanFull(),

                        SpatieMediaLibraryFileUpload::make('photo')
                            ->label('Foto')
                            ->collection('photo')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios(['1:1'])
                            ->required()
                            ->helperText('Imagen cuadrada recomendada (se muestra recortada en círculo).')
                            ->columnSpanFull(),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nombre')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('role.es')
                                    ->label('Cargo / rol (Español)')
                                    ->helperText('Ej: "Catador Q Grader".')
                                    ->required()
                                    ->maxLength(255),
                            ]),

                        TextInput::make('role.en')
                            ->label('Role (English)')
                            ->maxLength(255)
                            ->helperText('Opcional. Si lo dejas vacío, se usará el texto en español.'),
                    ]),

                Section::make('Configuración')
                    ->schema([
                        TextInput::make('sort_order')
                            ->label('Orden')
                            ->numeric()
                            ->default(0)
                            ->helperText('Las recomendaciones se muestran de menor a mayor. También puedes reordenarlas arrastrando en el listado.'),

                        Toggle::make('is_active')
                            ->label('Activa')
                            ->default(true)
                            ->helperText('Si la desactivas, deja de mostrarse en el Home.'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('photo')
                    ->collection('photo')
                    ->conversion('thumb')
                    ->circular()
                    ->label('Foto'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable(),

                Tables\Columns\TextColumn::make('role')
                    ->label('Cargo / rol'),

                Tables\Columns\TextColumn::make('quote')
                    ->label('Cita')
                    ->limit(50),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Orden')
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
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
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }
}
