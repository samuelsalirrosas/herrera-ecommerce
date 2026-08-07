<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BadgeResource\Pages;
use App\Models\Badge;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class BadgeResource extends Resource
{
    protected static ?string $model = Badge::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Gestión';

    protected static ?string $modelLabel = 'Etiqueta';

    protected static ?string $pluralModelLabel = 'Etiquetas';

    /**
     * CSS embebido inline (no depende de que el panel de Filament cargue el
     * stylesheet del sitio público) -- mismas 6 reglas que public/css/style.css,
     * para que la vista previa del formulario coincida exactamente con cómo se
     * ve en /tienda y en el detalle de producto.
     */
    public static function previewStyles(): string
    {
        return <<<CSS
            <style>
                .badge-preview-pill {
                    display: inline-block;
                    padding: 4px 10px;
                    border-radius: 6px;
                    font-size: 0.8rem;
                    font-weight: 500;
                    letter-spacing: 0.2px;
                }
                .badge-preview-default { background: #FFFFFF; color: #CBA258; border: 1px solid #CBA258; }
                .badge-preview-default-soft { background: #FFFFFF; color: #D9BC85; border: 1px solid #D9BC85; }
                .badge-preview-special { background: linear-gradient(135deg, #0A5A57 0%, #bb7d0f 100%); color: #FFFFFF; border: none; }
                .badge-preview-special-soft { background: linear-gradient(135deg, #0A5A57 0%, #bb7d0f 100%); color: #FFFFFF; border: none; }
                .badge-preview-info { background: #2E2E2E; color: #FFFFFF; border: none; }
                .badge-preview-info-soft { background: #E5E5E5; color: #6B7280; border: none; }
            </style>
            CSS;
    }

    public static function previewHtml(?string $name, ?string $group, ?string $colorVariant): HtmlString
    {
        if (! $group || ! $colorVariant) {
            return new HtmlString('<span class="text-sm text-gray-400">Elige grupo y color para ver la vista previa.</span>');
        }

        $suffix = $group === 'secundario' ? '-soft' : '';
        $class = "badge-preview-{$colorVariant}{$suffix}";
        $label = filled($name) ? $name : 'Nombre del badge';

        return new HtmlString(
            static::previewStyles()
            . '<span class="badge-preview-pill ' . $class . '">' . e($label) . '</span>'
        );
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // "name" es traducible (ver Badge::$translatable) -- 100% manual,
                // español e inglés visibles a la vez (sin selector de idioma). Sin
                // validación unique(): una vez "name" es JSON, la regla unique()
                // de Filament compararía contra el blob completo, no contra el
                // texto en español -- ver la migración que hizo "name" traducible
                // para el detalle. Catálogo chico, curado a mano por el admin.
                Grid::make(2)
                    ->schema([
                        Forms\Components\TextInput::make('name.es')
                            ->label('Nombre (Español)')
                            ->required()
                            ->live()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('name.en')
                            ->label('Name (English)')
                            ->live()
                            ->maxLength(255)
                            ->helperText('Opcional. Si lo dejas vacío, el sitio en inglés mostrará el nombre en español.'),
                    ]),

                Forms\Components\Select::make('group')
                    ->label('Grupo')
                    ->options([
                        'principal' => 'Principal (sobre la imagen)',
                        'secundario' => 'Secundario (debajo del precio)',
                    ])
                    ->required()
                    ->live()
                    // Solo 3 combinaciones grupo+color son válidas (ver
                    // Badge::booted()): Principal admite Default/Special,
                    // Secundario queda fijo en Info. Al cambiar de grupo hay
                    // que resincronizar color_variant para que no quede una
                    // combinación inválida colgando en el form.
                    ->afterStateUpdated(function (Forms\Set $set, Get $get, ?string $state) {
                        if ($state === 'secundario') {
                            $set('color_variant', 'info');
                        } elseif ($get('color_variant') === 'info') {
                            // Veníamos de Secundario (o de un dato legado):
                            // 'info' no es opción válida en Principal, forzar
                            // a elegir de nuevo.
                            $set('color_variant', null);
                        }
                    }),

                Forms\Components\Select::make('color_variant')
                    ->label('Color')
                    ->options(fn (Get $get): array => $get('group') === 'secundario'
                        ? ['info' => 'Info']
                        : ['default' => 'Default', 'special' => 'Special'])
                    ->disabled(fn (Get $get): bool => $get('group') === 'secundario')
                    // Un select disabled no se dehydrata por defecto en
                    // Filament -- lo forzamos para que 'info' sí se guarde.
                    ->dehydrated()
                    ->helperText(fn (Get $get) => $get('group') === 'secundario'
                        ? 'Los badges Secundarios siempre usan el color Info.'
                        : null)
                    ->required()
                    ->live(),

                Forms\Components\TextInput::make('sort_order')
                    ->label('Orden')
                    ->helperText('Controla el orden en que aparece esta opción en el formulario de producto.')
                    ->required()
                    ->numeric()
                    ->default(0),

                Forms\Components\Placeholder::make('preview')
                    ->label('Vista previa (Español)')
                    ->content(fn (Get $get) => static::previewHtml($get('name.es'), $get('group'), $get('color_variant'))),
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

                Tables\Columns\TextColumn::make('group')
                    ->label('Grupo')
                    ->formatStateUsing(fn (string $state) => $state === 'principal' ? 'Principal' : 'Secundario')
                    ->badge()
                    ->sortable(),

                Tables\Columns\TextColumn::make('color_variant')
                    ->label('Color')
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Orden')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->filters([
                Tables\Filters\SelectFilter::make('group')
                    ->label('Grupo')
                    ->options([
                        'principal' => 'Principal',
                        'secundario' => 'Secundario',
                    ]),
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
            'index' => Pages\ListBadges::route('/'),
            'create' => Pages\CreateBadge::route('/create'),
            'edit' => Pages\EditBadge::route('/{record}/edit'),
        ];
    }
}
