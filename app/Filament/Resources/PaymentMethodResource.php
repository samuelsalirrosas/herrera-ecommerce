<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentMethodResource\Pages;
use App\Models\PaymentMethod;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PaymentMethodResource extends Resource
{
    protected static ?string $model = PaymentMethod::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Método de pago';

    protected static ?string $pluralModelLabel = 'Métodos de pago';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Datos generales')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                                // El code es la clave que viaja a orders.payment_method y al radio
                                // del checkout -- se autogenera del nombre SOLO al crear (si ya
                                // tiene código, no lo tocamos: cambiarlo después de tener pedidos
                                // reales guardados con ese code rompería el historial).
                                if (filled($get('code'))) {
                                    return;
                                }

                                $set('code', Str::slug($state, '_'));
                            }),

                        TextInput::make('code')
                            ->label('Código interno')
                            ->required()
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->helperText('Se guarda en cada pedido para saber con qué método se pagó. Evita cambiarlo si ya hay pedidos usándolo.')
                            ->maxLength(50),

                        FileUpload::make('logo')
                            ->label('Logo')
                            ->image()
                            ->maxSize(2048)
                            ->directory('payment-methods/logos')
                            ->visibility('public')
                            ->helperText('Se muestra junto al nombre en la lista de métodos del checkout.'),

                        Toggle::make('is_active')
                            ->label('Activo')
                            ->helperText('Solo los métodos activos aparecen en el checkout.')
                            ->default(true),
                    ])
                    ->columns(2),

                Section::make('Código QR')
                    ->description('Para métodos tipo billetera digital (Yape, Plin, etc.) que se pagan escaneando un QR.')
                    ->schema([
                        Toggle::make('has_qr')
                            ->label('Este método usa QR')
                            ->live()
                            ->default(false)
                            ->columnSpanFull(),

                        FileUpload::make('qr_image')
                            ->label('Imagen del QR')
                            ->image()
                            ->maxSize(2048)
                            ->directory('payment-methods/qr')
                            ->visibility('public')
                            ->required(fn (Get $get) => $get('has_qr'))
                            ->visible(fn (Get $get) => $get('has_qr')),

                        TextInput::make('titular')
                            ->label('Titular')
                            ->maxLength(255)
                            ->helperText('Nombre de la persona o razón social a quien se le paga. Se muestra en el checkout sin importar si el celular está oculto.'),

                        TextInput::make('phone')
                            ->label('Celular')
                            ->tel()
                            ->maxLength(20)
                            ->visible(fn (Get $get) => $get('has_qr')),

                        Toggle::make('show_phone')
                            ->label('Mostrar el celular en el checkout')
                            ->helperText('Apágalo para que el checkout público solo muestre el QR y el titular, sin el número -- por seguridad del titular. El número igual queda guardado acá.')
                            ->default(true)
                            ->visible(fn (Get $get) => $get('has_qr')),
                    ])
                    ->columns(2),

                Section::make('Transferencia bancaria')
                    ->description('Para métodos sin QR (BCP, BBVA, etc.) donde el cliente hace una transferencia manual.')
                    ->schema([
                        TextInput::make('bank_name')
                            ->label('Nombre del banco')
                            ->maxLength(255)
                            ->helperText('Ej: "BCP". Se usa en el texto "Transfiere a nuestra cuenta {banco}".')
                            ->visible(fn (Get $get) => ! $get('has_qr')),

                        TextInput::make('account_number')
                            ->label('N° de cuenta')
                            ->maxLength(255)
                            ->visible(fn (Get $get) => ! $get('has_qr')),

                        TextInput::make('cci')
                            ->label('CCI')
                            ->maxLength(255)
                            ->visible(fn (Get $get) => ! $get('has_qr')),
                    ])
                    ->columns(2)
                    ->visible(fn (Get $get) => ! $get('has_qr')),

                Section::make('Verificación del pago')
                    ->description('Qué le pide el checkout al cliente para confirmar que ya pagó, antes de dejarlo finalizar el pedido.')
                    ->schema([
                        Toggle::make('requires_proof')
                            ->label('Exigir captura de pantalla del pago')
                            ->default(true),

                        TextInput::make('verification_code_length')
                            ->label('Dígitos del código a pedir')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(20)
                            ->helperText('0 o vacío = no se pide ningún código (ej. Plin). Ej: 3 para el código de seguridad de Yape, 8 para un N° de operación bancaria.'),

                        TextInput::make('verification_code_label')
                            ->label('Etiqueta del código')
                            ->maxLength(255)
                            ->helperText('Ej: "Código de Seguridad" o "N° de operación". Solo se usa si pediste dígitos arriba.'),

                        Textarea::make('verification_instructions')
                            ->label('Texto de instrucciones')
                            ->maxLength(500)
                            ->helperText('Frase que ve el cliente antes de ingresar el código, ej: "Para validar tu transferencia... envíanos el código de seguridad."')
                            ->columnSpanFull(),

                        TextInput::make('share_text')
                            ->label('Texto para "Compartir"')
                            ->maxLength(255)
                            ->helperText('Opcional. Texto que se comparte con el botón de compartir del checkout. Si lo dejas vacío, se arma uno automático (sin celular si está oculto).')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('logo')
                    ->label('')
                    ->size(32),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('code')
                    ->label('Código')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('has_qr')
                    ->label('QR')
                    ->boolean(),

                Tables\Columns\IconColumn::make('requires_proof')
                    ->label('Pide captura')
                    ->boolean(),

                Tables\Columns\TextColumn::make('verification_code_length')
                    ->label('Dígitos código')
                    ->placeholder('—'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activo')
                    ->boolean(),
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
            'index' => Pages\ListPaymentMethods::route('/'),
            'create' => Pages\CreatePaymentMethod::route('/create'),
            'edit' => Pages\EditPaymentMethod::route('/{record}/edit'),
        ];
    }
}
