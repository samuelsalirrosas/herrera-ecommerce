<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages;
use App\Filament\Resources\Products\RelationManagers;
use App\Models\Product;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationGroup = 'Gestión';

    protected static ?string $modelLabel = 'Producto';

    protected static ?string $pluralModelLabel = 'Productos';

    /**
     * Precio más bajo al que aplicaría el descuento general del producto: el
     * mínimo entre las variantes si tiene, o el Precio Base si no tiene
     * ninguna -- usado para topear un descuento de "monto fijo" y que nunca
     * pueda igualar o superar el precio de ninguna presentación (dejaría el
     * precio efectivo en S/ 0 o negativo, ver Product::calculateDiscountedPrice()).
     */
    protected static function minApplicablePrice(Get $get): ?float
    {
        $variantPrices = collect($get('variants') ?? [])
            ->pluck('price')
            ->filter(fn ($price) => is_numeric($price))
            ->map(fn ($price) => (float) $price);

        $lowest = $variantPrices->isNotEmpty()
            ? $variantPrices->min()
            : (is_numeric($get('price')) ? (float) $get('price') : null);

        // -0.01 para que un descuento fijo sea estrictamente MENOR al precio más
        // bajo, no igual -- igual dejaría ese precio efectivo en S/ 0.
        return $lowest === null ? null : round($lowest - 0.01, 2);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Group::make()
                    ->schema([
                        Section::make('Información del Producto')
                            ->schema([
                                TextInput::make('brand')
                                    ->label('Marca')
                                    ->placeholder('Ej: Herrera, Kemari, Yucatron')
                                    ->required()
                                    ->maxLength(20),

                                // "name"/"description"/"features" son traducibles (ver
                                // Product::$translatable) -- 100% manual, sin traducción
                                // automática ni API externa: el admin escribe ambos idiomas
                                // acá mismo, español e inglés visibles a la vez (no hay
                                // selector de idioma) para poder ver el español de referencia
                                // mientras se escribe la traducción. Español obligatorio (es
                                // el idioma fuente); inglés opcional -- si se deja vacío, el
                                // sitio en inglés muestra el español como fallback (ver
                                // Translatable::fallback() en AppServiceProvider).
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('name.es')
                                            ->label('Nombre (Español)')
                                            ->required()
                                            ->live(onBlur: true)
                                            // El slug se genera SOLO a partir del nombre en
                                            // español -- la URL del producto siempre es en
                                            // español (ver routes/web.php), sin importar el
                                            // nombre en inglés.
                                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),

                                        TextInput::make('name.en')
                                            ->label('Name (English)')
                                            ->helperText('Opcional. Si lo dejas vacío, el sitio en inglés mostrará el nombre en español.'),
                                    ]),

                                TextInput::make('slug')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->readOnly(),

                                RichEditor::make('description.es')
                                    ->label('Descripción (Español)')
                                    ->columnSpanFull(),

                                RichEditor::make('description.en')
                                    ->label('Description (English)')
                                    ->helperText('Opcional. Si la dejas vacía, el sitio en inglés mostrará la descripción en español.')
                                    ->columnSpanFull(),

                                // === CARACTERÍSTICAS TÉCNICAS ===
                                // ->live() es obligatorio acá, no cosmético: Livewire decide qué
                                // sincronizar comparando canonical vs. ephemeral clave por clave
                                // (ver vendor/livewire/livewire/dist/livewire.js, función diff()),
                                // y esa comparación ignora el ORDEN de las claves de un objeto --
                                // un reorder puro dentro del KeyValue (mismas claves/valores, solo
                                // reordenadas) no genera ningún "dirty" que enviar al servidor, así
                                // que sin ->live() el drag se ve bien en pantalla, el toast de
                                // guardado sale (el resto del registro sí se guarda), pero el orden
                                // real nunca llega al backend y se revierte al refrescar. ->live()
                                // fuerza cada cambio (incluido el reorder) a encolarse explícitamente
                                // vía $wire.set(..., true), evitando ese blind spot del diff.
                                KeyValue::make('features.es')
                                    ->label('Características Técnicas (Español, Opcional)')
                                    ->keyLabel('Característica (Ej: Altitud, Variedad)')
                                    ->valueLabel('Detalle (Ej: 1400 msnm, Criollo)')
                                    ->addActionLabel('Agregar característica')
                                    ->reorderable()
                                    ->live()
                                    ->columnSpanFull(),

                                KeyValue::make('features.en')
                                    ->label('Características Técnicas (English, Optional)')
                                    ->keyLabel('Feature (e.g. Altitude, Variety)')
                                    ->valueLabel('Detail (e.g. 1400 masl, Heirloom)')
                                    ->addActionLabel('Add feature')
                                    ->helperText('Opcional. Si lo dejas vacío, el sitio en inglés mostrará las características en español.')
                                    ->reorderable()
                                    ->live()
                                    ->columnSpanFull(),

                                // === PRECIO BASE (solo aplica sin variantes) ===
                                TextInput::make('price')
                                    ->label('Precio Base')
                                    ->helperText('Precio del producto cuando NO tiene ninguna variante/presentación registrada abajo. Si el producto tiene variantes, este campo se ignora -- cada variante tiene su propio precio. Debe ser mayor a S/ 0.')
                                    ->numeric()
                                    ->prefix('S/')
                                    ->required()
                                    ->minValue(0.01),

                                // === VARIACIONES (PESOS, TAMAÑOS, ETC) ===
                                Repeater::make('variants')
                                    ->label('Variaciones de Presentación (Opcional)')
                                    ->default([])
                                    ->schema([
                                        TextInput::make('name')
                                            ->label('Presentación (Ej: 250gr, 1kg)')
                                            ->required()
                                            ->distinct()
                                            ->validationMessages([
                                                'distinct' => 'Ya agregaste una variación con este mismo nombre.',
                                            ]),
                                        TextInput::make('price')
                                            ->label('Precio para esta opción')
                                            ->numeric()
                                            ->prefix('S/')
                                            ->required()
                                            ->minValue(0.01),
                                        Select::make('discount_type')
                                            ->label('Descuento individual (opcional)')
                                            ->options([
                                                'fixed' => 'Monto fijo',
                                                'percentage' => 'Porcentaje',
                                            ])
                                            ->native(false)
                                            ->live()
                                            ->helperText('Si el producto tiene un descuento general activo, ese descuento general tiene prioridad y este valor se ignora. Este descuento individual solo aplica si no hay un descuento general configurado.'),
                                        TextInput::make('discount_value')
                                            ->label('Valor del descuento')
                                            ->numeric()
                                            ->minValue(0.01)
                                            ->maxValue(function (Get $get) {
                                                if ($get('discount_type') === 'percentage') {
                                                    // 99.99 para que sea estrictamente MENOR a 100% -- un descuento
                                                    // de 100% o más dejaría el precio efectivo en S/ 0 o negativo.
                                                    return 99.99;
                                                }

                                                if ($get('discount_type') === 'fixed') {
                                                    // -0.01 para que sea estrictamente MENOR al precio, no igual --
                                                    // igual dejaría el precio efectivo en S/ 0 (ver minValue de "price").
                                                    return is_numeric($get('price')) ? round((float) $get('price') - 0.01, 2) : null;
                                                }

                                                return null;
                                            })
                                            ->validationMessages([
                                                'min' => fn (Get $get) => $get('discount_type') === 'percentage'
                                                    ? 'El porcentaje de descuento no puede ser negativo.'
                                                    : 'El valor del descuento no puede ser negativo.',
                                                'max' => fn (Get $get) => $get('discount_type') === 'percentage'
                                                    ? 'El porcentaje de descuento debe ser menor a 100%.'
                                                    : 'No puede ser mayor o igual al precio de esta variación.',
                                            ])
                                            ->prefix(fn (Get $get) => $get('discount_type') === 'fixed' ? 'S/' : null)
                                            ->suffix(fn (Get $get) => $get('discount_type') === 'percentage' ? '%' : null)
                                            ->visible(fn (Get $get) => filled($get('discount_type')))
                                            ->required(fn (Get $get) => filled($get('discount_type')))
                                            ->helperText(fn (Get $get) => match ($get('discount_type')) {
                                                'fixed' => 'No puede ser mayor o igual al precio de esta variación.',
                                                'percentage' => 'Debe ser menor a 100%.',
                                                default => null,
                                            }),
                                    ])
                                    ->columns(2)
                                    ->addActionLabel('Agregar variación')
                                    ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                                    ->collapsible() // Permite encogerlas para que no ocupen mucho espacio
                                    ->columnSpanFull(),

                                // === IMÁGENES ===
                                FileUpload::make('image')
                                    ->label('Imagen Principal')
                                    ->image()
                                    ->required()
                                    ->maxSize(5120)
                                    ->directory('products')
                                    ->visibility('public')
                                    ->columnSpanFull(),

                                FileUpload::make('images')
                                    ->label('Galería de Imágenes')
                                    ->image()
                                    ->maxSize(5120)
                                    ->directory('products')
                                    ->multiple()
                                    ->reorderable()
                                    ->panelLayout('grid')
                                    ->columnSpanFull(),
                            ])
                    ])
                    ->columnSpan(['lg' => 2]),

                Group::make()
                    ->schema([
                        Section::make('Configuración')
                            ->schema([
                                Select::make('category_id')
                                    ->label('Categoría')
                                    ->relationship('category', 'name')
                                    ->required()
                                    ->preload()
                                    ->searchable(),

                                Toggle::make('is_active')
                                    ->label('Publicado')
                                    ->required()
                                    ->default(true),

                                CheckboxList::make('principalBadges')
                                    ->relationship(
                                        name: 'principalBadges',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: fn ($query) => $query->where('badges.group', 'principal'),
                                    )
                                    ->label('Badges Principales')
                                    ->helperText('Máximo 2. Se muestran superpuestos sobre la imagen (carruseles y /tienda). El color de cada badge se define en el catálogo (Gestión > Badges), no acá.')
                                    ->maxItems(2),

                                CheckboxList::make('secundarioBadges')
                                    ->relationship(
                                        name: 'secundarioBadges',
                                        titleAttribute: 'name',
                                        modifyQueryUsing: fn ($query) => $query->where('badges.group', 'secundario'),
                                    )
                                    ->label('Badges Secundarios')
                                    ->helperText('Máximo 2. Se muestran debajo del precio. El color de cada badge se define en el catálogo (Gestión > Badges), no acá.')
                                    ->maxItems(2),
                            ]),

                        Section::make('Descuento')
                            ->schema([
                                Select::make('discount_type')
                                    ->label('Tipo de descuento')
                                    ->options([
                                        'fixed' => 'Monto fijo (S/)',
                                        'percentage' => 'Porcentaje (%)',
                                    ])
                                    ->native(false)
                                    ->live()
                                    ->helperText('Déjalo vacío si el producto no tiene descuento general.'),

                                TextInput::make('discount_value')
                                    ->label('Valor del descuento')
                                    ->numeric()
                                    ->minValue(0.01)
                                    ->maxValue(function (Get $get) {
                                        if ($get('discount_type') === 'percentage') {
                                            // 99.99 para que sea estrictamente MENOR a 100% -- un descuento
                                            // de 100% o más dejaría el precio efectivo en S/ 0 o negativo.
                                            return 99.99;
                                        }

                                        if ($get('discount_type') === 'fixed') {
                                            return static::minApplicablePrice($get);
                                        }

                                        return null;
                                    })
                                    ->validationMessages([
                                        'min' => fn (Get $get) => $get('discount_type') === 'percentage'
                                            ? 'El porcentaje de descuento no puede ser negativo.'
                                            : 'El valor del descuento no puede ser negativo.',
                                        'max' => fn (Get $get) => $get('discount_type') === 'percentage'
                                            ? 'El porcentaje de descuento debe ser menor a 100%.'
                                            : 'No puede ser mayor o igual al precio más bajo del producto.',
                                    ])
                                    ->prefix(fn (Get $get) => $get('discount_type') === 'fixed' ? 'S/' : null)
                                    ->suffix(fn (Get $get) => $get('discount_type') === 'percentage' ? '%' : null)
                                    ->visible(fn (Get $get) => filled($get('discount_type')))
                                    ->required(fn (Get $get) => filled($get('discount_type')))
                                    ->helperText('Se aplica a todas las presentaciones del producto por igual, incluso si alguna tiene un descuento individual propio. Si es monto fijo, no puede ser mayor o igual al precio más bajo del producto. Si es porcentaje, debe ser menor a 100%.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label('Foto'),

                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Categoría')
                    ->sortable(),

                TextColumn::make('price')
                    ->label('Precio')
                    // ->money('PEN') con locale es_PE ya antepone "S/" -- un
                    // ->prefix('S/ ') adicional acá duplicaba el símbolo.
                    ->money('PEN')
                    ->sortable(),

                // Suma de stock en todos los puntos de venta/variantes (ver
                // Product::totalStock()) -- el umbral exacto por fila vive en cada
                // Stock (ver StockResource), acá es solo una señal rápida al
                // escanear el listado, por eso el corte es un número fijo simple
                // (no la suma de low_stock_threshold de cada fila).
                TextColumn::make('stock')
                    ->label('Stock')
                    ->state(fn (Product $record) => $record->totalStock())
                    ->badge()
                    ->color(fn (int $state) => match (true) {
                        $state <= 0 => 'danger',
                        $state < 10 => 'warning',
                        default => 'success',
                    }),

                IconColumn::make('is_active')
                    ->boolean()
                    ->label('Activo'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Editar'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\StocksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}