<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HomeSlideResource\Pages;
use App\Models\HomeSlide;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\View;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class HomeSlideResource extends Resource
{
    protected static ?string $model = HomeSlide::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Contenido';

    protected static ?string $modelLabel = 'Slide del Home';

    protected static ?string $pluralModelLabel = 'Slider del Home';

    /**
     * Campos comunes de un botón (texto + destino: producto, categoría o URL
     * libre) -- reutilizado para el botón 1 (obligatorio) y el botón 2
     * (opcional). Reutiliza el mismo patrón de Select+relationship que
     * ProductResource usa para "category_id".
     */
    protected static function buttonFields(int $number, bool $required): array
    {
        return [
            Grid::make(2)
                ->schema([
                    TextInput::make("button_{$number}_label.es")
                        ->label('Texto del botón (Español)')
                        ->required($required)
                        ->maxLength(255)
                        ->live(debounce: 500),

                    TextInput::make("button_{$number}_label.en")
                        ->label('Button text (English)')
                        ->maxLength(255)
                        ->helperText('Opcional. Si lo dejas vacío, el sitio en inglés mostrará el texto en español.'),
                ]),

            Select::make("button_{$number}_type")
                ->label('El botón lleva a...')
                ->options([
                    'url' => 'URL libre (ej. #productos)',
                    'product' => 'Un producto específico',
                    'category' => 'Una categoría específica',
                ])
                ->native(false)
                ->live()
                ->default('url')
                ->required($required),

            TextInput::make("button_{$number}_url")
                ->label('URL')
                ->placeholder('#productos')
                ->helperText('Puede ser una URL completa o un ancla de la misma página, ej. #productos.')
                ->visible(fn (Get $get) => $get("button_{$number}_type") === 'url')
                ->required(fn (Get $get) => $required && $get("button_{$number}_type") === 'url'),

            Select::make("button_{$number}_product_id")
                ->label('Producto')
                ->relationship('button' . $number . 'Product', 'name')
                ->searchable()
                ->preload()
                ->visible(fn (Get $get) => $get("button_{$number}_type") === 'product')
                ->required(fn (Get $get) => $required && $get("button_{$number}_type") === 'product'),

            Select::make("button_{$number}_category_id")
                ->label('Categoría')
                ->relationship('button' . $number . 'Category', 'name')
                ->searchable()
                ->preload()
                ->visible(fn (Get $get) => $get("button_{$number}_type") === 'category')
                ->required(fn (Get $get) => $required && $get("button_{$number}_type") === 'category'),
        ];
    }

    /**
     * Resuelve la URL a mostrar en el preview en vivo para un campo
     * SpatieMediaLibraryFileUpload (background / product_image): si el
     * usuario acaba de subir/recortar un archivo, su estado trae un
     * TemporaryUploadedFile de Livewire (usamos su URL temporal); si el
     * campo no cambió, el estado solo trae el UUID del media ya guardado
     * (usamos la URL real del registro). Si el campo quedó vacío (imagen
     * removida o aún no subida), no hay nada que mostrar.
     */
    protected static function resolveMockupImageUrl(?array $state, ?HomeSlide $record, string $collection): ?string
    {
        $value = collect($state ?? [])->first();

        if ($value instanceof TemporaryUploadedFile) {
            return $value->temporaryUrl();
        }

        if (filled($value) && $record) {
            return $record->getFirstMediaUrl($collection) ?: null;
        }

        return null;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                View::make('filament.home-slides.mockup')
                    ->viewData(fn (Get $get, ?HomeSlide $record): array => [
                        'titleLine1' => $get('title_line1.es'),
                        'titleLine2' => $get('title_line2.es'),
                        'description' => $get('description.es'),
                        'button1Label' => $get('button_1_label.es'),
                        'button2Label' => $get('button_2_label.es'),
                        'backgroundUrl' => static::resolveMockupImageUrl($get('background'), $record, 'background'),
                        'productImageUrl' => static::resolveMockupImageUrl($get('product_image'), $record, 'product_image'),
                    ])
                    ->columnSpanFull(),

                Section::make('Textos del slide')
                    ->description('Español obligatorio (idioma fuente); inglés opcional, con fallback a español si se deja vacío.')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title_line1.es')
                                    ->label('Título - línea 1 (Español)')
                                    ->helperText('Ej: "Descubre"')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(debounce: 500),

                                TextInput::make('title_line1.en')
                                    ->label('Título - línea 1 (English)')
                                    ->maxLength(255),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('title_line2.es')
                                    ->label('Título - línea 2 resaltada (Español)')
                                    ->helperText('Ej: "KEMARI". Se muestra resaltada en color de acento.')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(debounce: 500),

                                TextInput::make('title_line2.en')
                                    ->label('Título - línea 2 resaltada (English)')
                                    ->maxLength(255),
                            ]),

                        Textarea::make('description.es')
                            ->label('Descripción (Español)')
                            ->required()
                            ->live(debounce: 500)
                            ->columnSpanFull(),

                        Textarea::make('description.en')
                            ->label('Description (English)')
                            ->helperText('Opcional. Si la dejas vacía, el sitio en inglés mostrará la descripción en español.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Imágenes')
                    ->description('Imagen de fondo del slide e imagen del producto superpuesta sobre ella.')
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('background')
                            ->label('Imagen de fondo')
                            ->collection('background')
                            ->image()
                            ->required()
                            ->imageEditor()
                            ->imageEditorViewportWidth(1920)
                            ->imageEditorViewportHeight(1000)
                            ->helperText('Medida recomendada: 1920x1000px (horizontal). Se recorta a esta proporción para cubrir todo el ancho del slider sin deformarse.')
                            ->columnSpanFull(),

                        SpatieMediaLibraryFileUpload::make('product_image')
                            ->label('Imagen de producto (superpuesta)')
                            ->collection('product_image')
                            ->image()
                            ->imageEditor()
                            ->imageEditorViewportWidth(800)
                            ->imageEditorViewportHeight(800)
                            ->helperText('Medida recomendada: 800x800px (cuadrada). Usa un PNG con fondo transparente: la imagen se muestra completa sobre el fondo, sin recortarla.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Botón 1 (obligatorio)')
                    ->schema(static::buttonFields(1, required: true)),

                Section::make('Botón 2 (opcional)')
                    ->description('Déjalo vacío si el slide solo debe mostrar un botón.')
                    ->schema(static::buttonFields(2, required: false)),

                Section::make('Configuración')
                    ->schema([
                        TextInput::make('sort_order')
                            ->label('Orden')
                            ->numeric()
                            ->default(0)
                            ->helperText('Los slides se muestran de menor a mayor. También puedes reordenarlos arrastrando en el listado.'),

                        Toggle::make('is_active')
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
                Tables\Columns\SpatieMediaLibraryImageColumn::make('background')
                    ->collection('background')
                    ->conversion('thumb')
                    ->label('Fondo'),

                Tables\Columns\TextColumn::make('title_line1')
                    ->label('Título')
                    ->formatStateUsing(fn (HomeSlide $record) => trim("{$record->title_line1} {$record->title_line2}")),

                Tables\Columns\TextColumn::make('description')
                    ->label('Descripción')
                    ->limit(50),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activo')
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
            'index' => Pages\ListHomeSlides::route('/'),
            'create' => Pages\CreateHomeSlide::route('/create'),
            'edit' => Pages\EditHomeSlide::route('/{record}/edit'),
        ];
    }
}
