<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages;
use App\Models\Category;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    // CORREGIDO: Usamos ?string simple para evitar conflictos de tipo
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    
    // CORREGIDO: Usamos ?string simple
    protected static ?string $navigationGroup = 'Gestión';

    protected static ?string $modelLabel = 'Categoría';

    protected static ?string $pluralModelLabel = 'Categorías';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // "name" es traducible (ver Category::$translatable) -- 100% manual,
                // español e inglés visibles a la vez (sin selector de idioma) para
                // poder ver el español de referencia mientras se escribe el inglés.
                // Español obligatorio (idioma fuente); inglés opcional, con fallback
                // a español si se deja vacío.
                Grid::make(2)
                    ->schema([
                        TextInput::make('name.es')
                            ->label('Nombre (Español)')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),

                        TextInput::make('name.en')
                            ->label('Name (English)')
                            ->maxLength(255)
                            ->helperText('Opcional. Si lo dejas vacío, el sitio en inglés mostrará el nombre en español.'),
                    ]),

                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),

                // "description" también es traducible -- mismo criterio que "name":
                // español e inglés visibles a la vez, inglés opcional con fallback.
                Textarea::make('description.es')
                    ->label('Descripción (Español)')
                    ->columnSpanFull(),

                Textarea::make('description.en')
                    ->label('Description (English)')
                    ->helperText('Opcional. Si la dejas vacía, el sitio en inglés mostrará la descripción en español.')
                    ->columnSpanFull(),

                SpatieMediaLibraryFileUpload::make('image')
                    ->label('Imagen')
                    ->collection('image')
                    ->image()
                    ->imageEditor()
                    ->imageCropAspectRatio('3:4')
                    ->imageEditorAspectRatios(['3:4'])
                    ->imageEditorViewportWidth(900)
                    ->imageEditorViewportHeight(1200)
                    ->helperText('Medida recomendada: 900x1200px (vertical, proporción 3:4). Se usa como fondo de la tarjeta de esta categoría en la sección "Nuestras Líneas de Origen" de la Home.')
                    ->columnSpanFull(),

                Toggle::make('is_active')
                    ->required()
                    ->default(true),

                Section::make('Visibilidad en la Home')
                    ->description('Controla si esta categoría aparece en la sección "Nuestras Líneas de Origen" de la Home, y en qué posición.')
                    ->schema([
                        Toggle::make('is_featured_home')
                            ->label('Destacada en Home')
                            ->default(false),

                        TextInput::make('sort_order')
                            ->label('Orden')
                            ->numeric()
                            ->default(0)
                            ->helperText('Las categorías destacadas se muestran de menor a mayor.'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('image')
                    ->collection('image')
                    ->conversion('thumb')
                    ->label('Imagen'),
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('slug')->searchable(),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
                Tables\Columns\IconColumn::make('is_featured_home')->label('Destacada en Home')->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label('Orden')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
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
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}