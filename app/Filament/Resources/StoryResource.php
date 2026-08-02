<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StoryResource\Pages;
use App\Models\Story;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class StoryResource extends Resource
{
    // 190MB en KB (Filament valida en KB) -- deja margen bajo el
    // post_max_size/upload_max_filesize de 200MB configurado en php.ini
    // (ver CLAUDE.md/notas de despliegue), para que quien suba un archivo
    // más grande reciba el mensaje de validación de Filament en vez de un
    // error genérico de PHP al truncarse la subida.
    private const MEDIA_MAX_SIZE_KB = 190 * 1024;

    protected static ?string $model = Story::class;

    protected static ?string $navigationIcon = 'heroicon-o-film';

    protected static ?string $navigationGroup = 'Contenido';

    protected static ?string $modelLabel = 'Story';

    protected static ?string $pluralModelLabel = 'Stories';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Portada de la historia')
                    ->description('La burbuja circular que se muestra en el Home, sección "Herrera en Acción".')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title.es')
                                    ->label('Título (Español)')
                                    ->helperText('Se muestra debajo de la burbuja, ej: "Congreso APEC 2026".')
                                    ->required()
                                    ->maxLength(60),

                                TextInput::make('title.en')
                                    ->label('Title (English)')
                                    ->maxLength(60)
                                    ->helperText('Opcional. Si lo dejas vacío, se usará el texto en español.'),
                            ]),

                        SpatieMediaLibraryFileUpload::make('cover')
                            ->label('Foto de portada')
                            ->collection('cover')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios(['1:1'])
                            ->required()
                            ->helperText('Imagen cuadrada recomendada (se muestra recortada en círculo).')
                            ->columnSpanFull(),
                    ]),

                Section::make('Configuración')
                    ->schema([
                        TextInput::make('sort_order')
                            ->label('Orden')
                            ->numeric()
                            ->default(0)
                            ->helperText('Las burbujas se muestran de menor a mayor. También puedes reordenarlas arrastrando en el listado.'),

                        Toggle::make('is_active')
                            ->label('Activa')
                            ->default(true),
                    ])
                    ->columns(2),

                Section::make('Contenido de la historia')
                    ->description('Fotos o videos que se muestran en el visor al hacer click en la burbuja, en orden.')
                    ->schema([
                        Repeater::make('items')
                            ->label('Slides')
                            ->relationship('items')
                            ->schema([
                                SpatieMediaLibraryFileUpload::make('media')
                                    ->label('Foto o video')
                                    ->collection('media')
                                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm'])
                                    ->maxSize(self::MEDIA_MAX_SIZE_KB)
                                    ->required()
                                    // Sin esto, FilePond deja el preview de video a su tamaño
                                    // natural (puede ocupar toda la pantalla) -- lo acotamos a
                                    // una caja chica y fija, igual que cualquier otro preview
                                    // del panel (el ancho lo limita extraAttributes, ya que
                                    // panelAspectRatio solo controla el alto relativo al ancho).
                                    ->imagePreviewHeight('160')
                                    ->panelAspectRatio('2:1')
                                    ->panelLayout('integrated')
                                    ->extraAttributes(['style' => 'max-width: 320px;'])
                                    ->helperText('Peso máximo por archivo: 190MB. Para videos, usa clips cortos y livianos.'),

                                TextInput::make('duration')
                                    ->label('Duración (segundos)')
                                    ->numeric()
                                    ->default(5)
                                    ->helperText('Solo aplica a fotos -- los videos avanzan al terminar su propia reproducción.'),
                            ])
                            ->orderColumn('sort_order')
                            ->reorderableWithButtons()
                            ->collapsible()
                            ->addActionLabel('Agregar foto/video')
                            ->minItems(1)
                            ->columns(1),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\SpatieMediaLibraryImageColumn::make('cover')
                    ->collection('cover')
                    ->conversion('thumb')
                    ->circular()
                    ->label('Portada'),

                Tables\Columns\TextColumn::make('title')
                    ->label('Título'),

                Tables\Columns\TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Slides'),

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
            'index' => Pages\ListStories::route('/'),
            'create' => Pages\CreateStory::route('/create'),
            'edit' => Pages\EditStory::route('/{record}/edit'),
        ];
    }
}
