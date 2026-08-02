<?php

namespace App\Livewire;

use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Support\ShippingFreeRules\ShippingFreeRuleResolver;
use App\Support\Ubigeo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Checkout extends Component
{
    use WithFileUploads;

    public $cartItems = [];
    public $total = 0;
    public $subtotal = 0;
    public $metodoPago = 'yape';

    // Verificación de pago (Step 3): código de seguridad Yape (3 dígitos) o
    // número de operación BCP/BBVA (8 dígitos), uno por input -- ver
    // handleOtpInput/handleOtpKeydown en checkout.blade.php. Plin no pide código.
    public array $yapeCode = ['', '', ''];
    public array $operationCode = ['', '', '', '', '', '', '', ''];
    public $paymentProof = null; // captura de pantalla (Yape/Plin), TemporaryUploadedFile

    // Etapa interna cuando se usa anidado dentro del timeline de /carrito:
    // 'entrega' (datos + dirección + envío) o 'pago' (método de pago).
    public string $stage = 'entrega';

    // Variables para la pantalla de éxito
    public $isSuccess = false;
    public $whatsappUrl = '';

    // Variables para guardar el resumen visual después de limpiar el carrito
    public $savedCartItems = [];
    public $savedTotal = 0;
    public $savedCostoEnvio = 0;
    public $savedPromocionEnvio = 0;
    public $savedCouponDiscount = 0;
    public $savedCouponCode = null;
    public $orderNumber = '';
    public $orderDate = '';
    public $orderStatus = '';
    public $savedDireccionLabel = '';
    public $savedDireccionValor = '';

    // Datos de contacto (independientes de la dirección)
    public $nombres, $apellidos, $correo;

    // Variable para el checkbox de promociones (T&C ahora se aceptan por clickwrap, ver checkout.blade.php)
    public $acceptPromos = false;

    // Direcciones guardadas (checkout ya requiere login+onboarding completo por
    // middleware/CartComponent::irAlCheckout, pero se guardan con Auth::check()
    // como salvaguarda defensiva por si se accede a este componente de otra forma).
    public $userAddresses = [];
    public $hasSavedAddresses = false;
    public $selectedAddressId = null;
    public $showAddressSwitcher = false;
    public $addressConfirmed = false;

    // Formulario de dirección nueva
    public $formDepartamentoId = null;
    public $formDepartamentoNombre = null;
    public $formProvinciaId = null;
    public $formProvinciaNombre = null;
    public $formDistritoId = null;
    public $formDistritoNombre = null;
    public $formCalle = '';
    public $formNumero = '';
    public $formInterior = '';
    public $formCelular = '';
    public $formLabel = '';
    public $formFavorita = false;
    public $provinciasDisponibles = [];
    public $distritosDisponibles = [];

    // Opciones de entrega: 'domicilio' (Despacho Programado) o 'retiro' (Punto de retiro)
    public $deliveryOption = 'domicilio';
    public $selectedPickupPointKey = null;
    public $showPickupPointPicker = false;
    public $pickupDate = null;
    public $showDeliveryDatePicker = false;
    public $deliveryDate = null;
    public $deliveryTimeSlot = null;
    public $costoEnvio = 10;
    public ?ShippingZone $shippingZone = null;

    // true si alguna regla activa de shipping_free_rules aplica a este carrito
    // (ver ShippingFreeRuleResolver) -- activa la promoción sobre el costo de
    // envío del pedido completo (ver promocionEnvioGratis()), solo aplica con
    // Despacho Programado.
    public bool $envioGratisPromoActiva = false;

    // Cupón de descuento (Step 3 / pago). Se guarda solo el id + code aplicados
    // -- el descuento se recalcula siempre desde BD (ver calcularDescuentoCupon())
    // para revalidar vigencia/monto mínimo si el carrito cambia después de aplicarlo.
    public $couponCode = '';
    public ?int $appliedCouponId = null;
    public ?string $appliedCouponCode = null;
    public $couponDiscount = 0;

    protected $messages = [
        'nombres.required'     => 'El nombre es obligatorio.',
        'apellidos.required'   => 'El apellido es obligatorio.',
        'correo.required'      => 'El correo es obligatorio.',
        'correo.email'         => 'Ingresa un correo válido (ejemplo@correo.com).',
        'formDepartamentoId.required' => 'Selecciona un departamento.',
        'formProvinciaId.required'    => 'Selecciona una provincia.',
        'formDistritoId.required'     => 'Selecciona un distrito.',
        'formCalle.required'          => 'La calle es obligatoria.',
        'formNumero.required'         => 'El número es obligatorio.',
        'formCelular.required'        => 'El celular es obligatorio.',
        'formCelular.digits'          => 'El celular debe tener exactamente 9 dígitos.',
        'formLabel.required'          => 'Ponle un nombre a esta dirección (ej. "Casa").',
    ];

    public function mount()
    {
        $this->loadCart();

        // Si después de cargar el carrito, está vacío, lo expulsamos a la página del carrito
        if (empty($this->cartItems)) {
            return redirect()->route('cart.index');
        }

        if (Auth::check()) {
            $this->correo = $this->correo ?: Auth::user()->email;

            if (! $this->nombres && ! $this->apellidos) {
                [$this->nombres, $this->apellidos] = array_pad(explode(' ', Auth::user()->name, 2), 2, '');
            }

            $this->formCelular = $this->formCelular ?: (Auth::user()->phone ?? '');

            $this->cargarDireccionesGuardadas();
        }

        if ($this->addressConfirmed) {
            $this->recalcularEntregaDesdeDireccion();
        }
    }

    protected function cargarDireccionesGuardadas(): void
    {
        $this->userAddresses = Auth::user()->addresses()->get();
        $this->hasSavedAddresses = $this->userAddresses->isNotEmpty();

        if ($this->hasSavedAddresses) {
            $default = $this->userAddresses->firstWhere('es_favorita', true) ?? $this->userAddresses->first();
            $this->selectedAddressId = $default->id;
            $this->addressConfirmed = true;
        }
    }

    public function loadCart()
    {
        $sessionCart = session()->get('cart', []);
        $this->cartItems = [];
        $subtotal_temporal = 0;

        foreach ($sessionCart as $cartId => $data) {
            $parts = explode('-', $cartId, 2);
            $product = Product::with('secundarioBadges')->find($parts[0]);

            if ($product) {
                $variantName = null;
                $matchedVariant = null;

                if (isset($parts[1]) && $product->variants) {
                    foreach ($product->variants as $variant) {
                        if (str_replace(' ', '', $variant['name']) === $parts[1]) {
                            $matchedVariant = $variant;
                            $variantName = $variant['name'];
                            break;
                        }
                    }
                }

                // Precio con descuento ya aplicado (individual de la variante, uniforme del producto, o del precio base)
                $priceInfo = $matchedVariant
                    ? $product->variantPriceInfo($matchedVariant)
                    : $product->basePriceInfo();
                $price = $priceInfo['effective'];

                $this->cartItems[] = [
                    'cart_key' => $cartId,
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'variant' => $variantName,
                    'qty' => $data['qty'],
                    'price' => $price,
                    'original_price' => $priceInfo['original'],
                    'image'   => $product->image ? 'storage/' . $product->image : 'images/producto-cafe.png',
                    'tiene_envio_gratis' => $product->tieneEnvioGratis(),
                ];
                $subtotal_temporal += ($price * $data['qty']);
            }
        }
        $this->subtotal = $subtotal_temporal;
        $this->envioGratisPromoActiva = ShippingFreeRuleResolver::envioGratisAplica($this->cartItems, $this->subtotal);
        $this->calcularTotal();
    }

    public function removeCartItem($cartKey)
    {
        $cart = session()->get('cart', []);
        unset($cart[$cartKey]);
        session()->put('cart', $cart);

        // Le avisamos a CartCounter (navbar) que este item ya no existe, igual que CartComponent::removeItem
        $this->dispatch('cart-updated');
        $this->dispatch('removeFromCart', productId: $cartKey);

        $this->loadCart();

        if (empty($this->cartItems)) {
            return redirect()->route('cart.index');
        }
    }

    public function calcularTotal()
    {
        $this->couponDiscount = $this->calcularDescuentoCupon();
        $this->total = $this->subtotal + $this->costoEnvio - $this->promocionEnvioGratis() - $this->couponDiscount;
    }

    /**
     * Suma de precios ORIGINALES (sin descuento) de todos los productos del
     * carrito -- para el acordeón "Productos (X)" del resumen. $subtotal ya es
     * la suma de precios con descuento (efectivos), no hace falta duplicarla.
     */
    public function totalProductosOriginal(): float
    {
        return collect($this->cartItems)->sum(fn (array $item) => $item['original_price'] * $item['qty']);
    }

    /**
     * Monto de la promoción "Envío gratis": cubre el costo de envío completo
     * cuando al menos 1 producto del carrito trae el badge, y solo con Despacho
     * Programado (Punto de retiro ya es gratis, no hay nada que descontar).
     * Mismo valor que costoEnvio para que al restarlo en el Total, el efecto neto
     * sea que el cliente no paga envío.
     */
    public function promocionEnvioGratis(): float
    {
        if ($this->deliveryOption !== 'domicilio' || ! $this->envioGratisPromoActiva) {
            return 0;
        }

        return (float) $this->costoEnvio;
    }

    /**
     * Descuento del cupón aplicado, revalidando en cada llamada (vigencia,
     * límite de usos, monto mínimo) contra el subtotal ACTUAL -- si el carrito
     * cambió después de aplicarlo (ej. se quitó un producto y ya no llega al
     * mínimo), el cupón se descarta acá silenciosamente en vez de dejar un
     * descuento inválido en el total.
     */
    protected function calcularDescuentoCupon(): float
    {
        if (! $this->appliedCouponId) {
            return 0;
        }

        $coupon = Coupon::find($this->appliedCouponId);

        if (! $coupon || ! $coupon->esValidoPara($this->subtotal)) {
            $this->appliedCouponId = null;
            $this->appliedCouponCode = null;
            return 0;
        }

        return $coupon->calcularDescuento($this->subtotal);
    }

    public function aplicarCupon(): void
    {
        $this->resetErrorBag('couponCode');

        if (trim($this->couponCode) === '') {
            $this->addError('couponCode', 'Ingresa un código de cupón.');
            return;
        }

        $code = Coupon::normalizeCode($this->couponCode);

        if ($code === '') {
            $this->addError('couponCode', 'El código solo puede tener letras y números, sin espacios, tildes ni símbolos.');
            return;
        }

        $coupon = Coupon::where('code', $code)->first();

        if (! $coupon) {
            $this->addError('couponCode', 'Este cupón no existe.');
            return;
        }

        if ($razon = $coupon->razonInvalidez($this->subtotal)) {
            $this->addError('couponCode', $razon);
            return;
        }

        $this->appliedCouponId = $coupon->id;
        $this->appliedCouponCode = $coupon->code;
        $this->couponCode = '';
        $this->calcularTotal();
    }

    /** Refleja en el input, en vivo, la misma restricción de charset que el panel de Filament (ver CouponResource::form()). */
    public function updatedCouponCode($value): void
    {
        $this->couponCode = Coupon::normalizeCode($value);

        // Cualquier edición del campo (escribir, borrar, limpiar con el botón "x")
        // descarta el error de la validación anterior -- no tiene sentido seguir
        // mostrando "Este cupón no existe" sobre un código que el usuario ya cambió.
        $this->resetErrorBag('couponCode');
    }

    public function quitarCupon(): void
    {
        $this->appliedCouponId = null;
        $this->appliedCouponCode = null;
        $this->resetErrorBag('couponCode');
        $this->calcularTotal();
    }

    protected function rules(): array
    {
        return [
            'nombres'     => 'required|string|min:2',
            'apellidos'   => 'required|string|min:2',
            'correo'      => 'required|email',
            'formDepartamentoId' => 'required|string',
            'formProvinciaId'    => 'required|string',
            'formDistritoId'     => 'required|string',
            'formCalle'          => 'required|string|min:3',
            'formNumero'         => 'required|string',
            'formCelular'        => 'required|digits:9',
            'formLabel'          => Auth::check() ? 'required|string' : 'nullable|string',
        ];
    }

    protected function validarSolo(array $keys): void
    {
        $this->validate(collect($this->rules())->only($keys)->all());
    }

    /**
     * Valida la verificación de pago del Step 3 según el método activo:
     * Yape exige captura + código de 3 dígitos, Plin solo captura, BCP/BBVA
     * solo el número de operación de 8 dígitos.
     */
    protected function validarVerificacionPago(): void
    {
        if (in_array($this->metodoPago, ['yape', 'plin']) && ! $this->paymentProof) {
            $this->addError('paymentProof', 'Debes subir una captura de pantalla del pago.');
        }

        if ($this->metodoPago === 'yape' && count(array_filter($this->yapeCode, fn ($d) => $d !== '')) < 3) {
            $this->addError('yapeCode', 'Ingresa el código de seguridad de 3 dígitos.');
        }

        if (in_array($this->metodoPago, ['bcp', 'bbva']) && count(array_filter($this->operationCode, fn ($d) => $d !== '')) < 8) {
            $this->addError('operationCode', 'Ingresa el número de operación de 8 dígitos.');
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages($this->getErrorBag()->toArray());
        }
    }

    public function updated($propertyName)
    {
        // Solo valida en vivo las propiedades que tienen regla definida (los campos de
        // contacto y del formulario de dirección) -- el resto (selects de entrega, etc.)
        // no participa de $rules() y validateOnly() los ignora sin error.
        if (array_key_exists($propertyName, $this->rules())) {
            $this->validateOnly($propertyName);
        }
    }

    public function updatedFormDepartamentoId($value)
    {
        $this->formDepartamentoNombre = Ubigeo::nombre($value);
        $this->formProvinciaId = null;
        $this->formProvinciaNombre = null;
        $this->formDistritoId = null;
        $this->formDistritoNombre = null;
        $this->provinciasDisponibles = Ubigeo::provinciasDe($value);
        $this->distritosDisponibles = [];
    }

    public function updatedFormProvinciaId($value)
    {
        $this->formProvinciaNombre = Ubigeo::nombre($value);
        $this->formDistritoId = null;
        $this->formDistritoNombre = null;
        $this->distritosDisponibles = Ubigeo::distritosDe($value);
    }

    public function updatedFormDistritoId($value)
    {
        $this->formDistritoNombre = Ubigeo::nombre($value);
    }

    public function updatedSelectedAddressId($value)
    {
        if ($value === '__new__') {
            $this->resetFormDireccion();
            $this->selectedAddressId = null;
            $this->addressConfirmed = false;
            $this->showAddressSwitcher = false;
            return;
        }

        $this->showAddressSwitcher = false;
        $this->recalcularEntregaDesdeDireccion();
    }

    public function updatedDeliveryOption()
    {
        $this->recalcularCostoEnvio();
    }

    // Al cambiar de método de pago se descarta la verificación ya ingresada
    // (código y/o captura) del método anterior, para no enviarla por error
    // asociada al método nuevo.
    public function updatedMetodoPago()
    {
        $this->yapeCode = ['', '', ''];
        $this->operationCode = ['', '', '', '', '', '', '', ''];
        $this->paymentProof = null;
        $this->resetErrorBag(['paymentProof', 'yapeCode', 'operationCode']);
    }

    /** Código de verificación ingresado en el Step 3, según el método de pago activo. Null para Plin (no aplica). */
    protected function codigoVerificacionPago(): ?string
    {
        return match ($this->metodoPago) {
            'yape' => implode('', $this->yapeCode),
            'bcp', 'bbva' => implode('', $this->operationCode),
            default => null,
        };
    }

    public function updatedSelectedPickupPointKey($value)
    {
        $punto = PickupPoint::find($value);

        if ($punto) {
            $this->pickupDate = $this->sumarDiasHabiles($punto->dias_disponibilidad)->format('Y-m-d');
        }

        $this->showPickupPointPicker = false;
    }

    // El panel de fecha/horario (showDeliveryDatePicker) queda abierto tras elegir
    // uno de los dos selects, ya que comparten el mismo desplegable combinado.

    protected function resetFormDireccion(): void
    {
        $this->formDepartamentoId = null;
        $this->formDepartamentoNombre = null;
        $this->formProvinciaId = null;
        $this->formProvinciaNombre = null;
        $this->formDistritoId = null;
        $this->formDistritoNombre = null;
        $this->formCalle = '';
        $this->formNumero = '';
        $this->formInterior = '';
        $this->formCelular = Auth::user()->phone ?? '';
        $this->formLabel = '';
        $this->formFavorita = false;
        $this->provinciasDisponibles = [];
        $this->distritosDisponibles = [];
    }

    public function toggleAddressSwitcher()
    {
        $this->showAddressSwitcher = ! $this->showAddressSwitcher;
    }

    public function guardarNuevaDireccion()
    {
        $this->validarSolo([
            'formDepartamentoId',
            'formProvinciaId',
            'formDistritoId',
            'formCalle',
            'formNumero',
            'formCelular',
            'formLabel',
        ]);

        if (Auth::check()) {
            $address = Address::crearParaUsuario(Auth::id(), [
                'label' => $this->formLabel,
                'departamento_id' => $this->formDepartamentoId,
                'departamento_nombre' => $this->formDepartamentoNombre,
                'provincia_id' => $this->formProvinciaId,
                'provincia_nombre' => $this->formProvinciaNombre,
                'distrito_id' => $this->formDistritoId,
                'distrito_nombre' => $this->formDistritoNombre,
                'calle' => $this->formCalle,
                'numero' => $this->formNumero,
                'interior' => $this->formInterior ?: null,
                'celular' => $this->formCelular,
                'es_favorita' => $this->formFavorita,
            ]);

            $this->cargarDireccionesGuardadas();
            $this->selectedAddressId = $address->id;
        }

        $this->addressConfirmed = true;
        $this->recalcularEntregaDesdeDireccion();
    }

    protected function direccionSeleccionada(): ?Address
    {
        if (! $this->selectedAddressId) {
            return null;
        }

        return $this->userAddresses->firstWhere('id', (int) $this->selectedAddressId);
    }

    /**
     * Dirección "efectiva" para esta compra: la guardada seleccionada, o (si
     * todavía no hay ninguna persistida) la que se acaba de escribir en el formulario.
     */
    protected function direccionEfectiva(): array
    {
        if ($address = $this->direccionSeleccionada()) {
            return [
                'calle' => $address->calle,
                'numero' => $address->numero,
                'interior' => $address->interior,
                'departamento' => $address->departamento_nombre,
                'provincia' => $address->provincia_nombre,
                'distrito' => $address->distrito_nombre,
                'celular' => $address->celular,
            ];
        }

        return [
            'calle' => $this->formCalle,
            'numero' => $this->formNumero,
            'interior' => $this->formInterior,
            'departamento' => $this->formDepartamentoNombre,
            'provincia' => $this->formProvinciaNombre,
            'distrito' => $this->formDistritoNombre,
            'celular' => $this->formCelular,
        ];
    }

    protected function recalcularEntregaDesdeDireccion(): void
    {
        $direccion = $this->direccionEfectiva();

        // Distinguimos un punto de retiro que REALMENTE cubre esta dirección del
        // punto is_default usado solo como relleno del selector -- así no
        // recomendamos por defecto un punto lejano (ej. Chanchamayo) para una
        // dirección sin ningún punto real cerca (ej. Cajamarca).
        $puntoExacto = PickupPoint::resolverExactoPara($direccion['departamento'], $direccion['provincia'], $direccion['distrito']);
        $puntoResuelto = $puntoExacto ?? PickupPoint::where('active', true)->where('is_default', true)->first();
        $this->selectedPickupPointKey = $puntoResuelto?->id;

        if ($puntoResuelto) {
            $this->pickupDate = $this->sumarDiasHabiles($puntoResuelto->dias_disponibilidad)->format('Y-m-d');
        }

        $diasDespacho = strtolower((string) $direccion['departamento']) === 'lima' ? 2 : 5;
        $this->deliveryDate = $this->sumarDiasHabiles($diasDespacho)->format('Y-m-d');

        if (! $this->deliveryTimeSlot) {
            $this->deliveryTimeSlot = $this->horariosDisponibles()[0]['value'];
        }

        $this->shippingZone = ShippingZone::resolverPara($direccion['departamento'], $direccion['provincia'], $direccion['distrito']);

        if ($puntoExacto) {
            // Hay un punto de retiro real (departamento/provincia/distrito) que cubre
            // esta dirección -- se prioriza sobre Despacho Programado aunque también
            // haya zona de envío disponible.
            $this->deliveryOption = 'retiro';
        } elseif ($this->shippingZone) {
            // Ningún punto de retiro real cerca de esta dirección (solo el is_default
            // de relleno, si lo hay) -- recomendamos Despacho Programado.
            $this->deliveryOption = 'domicilio';
        } else {
            // Ni punto de retiro real ni zona de envío (ni siquiera la zona default):
            // no hay precio que mostrar para Despacho Programado, así que no lo dejamos
            // como opción seleccionada -- Punto de retiro siempre tiene un fallback válido.
            $this->deliveryOption = 'retiro';
        }

        $this->recalcularCostoEnvio();
    }

    public function direccionActivaResumen(): ?string
    {
        $direccion = $this->direccionEfectiva();

        if (empty($direccion['calle'])) {
            return null;
        }

        $linea = trim("{$direccion['calle']} {$direccion['numero']}");

        if (! empty($direccion['interior'])) {
            $linea .= ", {$direccion['interior']}";
        }

        return "{$linea}, {$direccion['distrito']}";
    }

    /** Precio de Despacho Programado según la zona resuelta para la dirección activa, sin importar la opción de entrega elegida ahora mismo. Null si no hay cobertura. */
    public function costoEnvioDomicilio(): ?float
    {
        return $this->shippingZone ? (float) $this->shippingZone->price : null;
    }

    protected function recalcularCostoEnvio(): void
    {
        if ($this->deliveryOption === 'retiro') {
            $this->costoEnvio = 0;
        } else {
            $this->costoEnvio = $this->shippingZone ? (float) $this->shippingZone->price : 0;
        }

        $this->calcularTotal();
    }

    protected function sumarDiasHabiles(int $dias): Carbon
    {
        $fecha = Carbon::today();
        $sumados = 0;

        while ($sumados < $dias) {
            $fecha = $fecha->copy()->addDay();
            if (! $fecha->isWeekend()) {
                $sumados++;
            }
        }

        return $fecha;
    }

    /** Próximas fechas hábiles disponibles para elegir manualmente (despacho programado). */
    public function proximasFechasHabiles(int $cantidad = 5): array
    {
        $fechas = [];
        for ($i = 1; $i <= $cantidad; $i++) {
            $fechas[] = $this->sumarDiasHabiles($i)->format('Y-m-d');
        }

        return array_values(array_unique($fechas));
    }

    /** Bloques horarios de 1 hora disponibles para el despacho programado (9am a 6pm). */
    public function horariosDisponibles(): array
    {
        $horarios = [];
        for ($hora = 9; $hora < 18; $hora++) {
            $inicio = Carbon::createFromTime($hora, 0);
            $fin = Carbon::createFromTime($hora + 1, 0);
            $horarios[] = [
                'value' => $inicio->format('H:i') . '-' . $fin->format('H:i'),
                'label' => $inicio->format('g:i a') . ' - ' . $fin->format('g:i a'),
            ];
        }

        return $horarios;
    }

    public function horarioLabel(?string $value): ?string
    {
        foreach ($this->horariosDisponibles() as $horario) {
            if ($horario['value'] === $value) {
                return $horario['label'];
            }
        }

        return null;
    }

    // Valida solo los datos de entrega y avanza a la etapa de método de pago.
    public function irAPago()
    {
        if (! $this->addressConfirmed) {
            $this->addError('addressConfirmed', 'Debes guardar o seleccionar una dirección de entrega.');
            return;
        }

        $this->validarSolo(['nombres', 'apellidos', 'correo']);

        $this->stage = 'pago';
        $this->dispatch('checkout-stage-changed', stage: 'pago');
    }

    // Se dispara desde volverAEntrega() y también al hacer clic en el nodo
    // "Entrega" del timeline superior (ver CartComponent::goToStep).
    #[On('go-to-entrega')]
    public function volverAEntrega()
    {
        $this->stage = 'entrega';
        $this->dispatch('checkout-stage-changed', stage: 'entrega');
    }

    public function render()
    {
        return view('livewire.checkout');
    }

    public function procesarPedido()
    {

        // 1. SALVAGUARDA: Si el carrito está vacío, detenemos el proceso
        if (empty($this->cartItems)) {
            return redirect()->route('cart.index');
        }

        if (! $this->addressConfirmed) {
            $this->addError('addressConfirmed', 'Debes guardar o seleccionar una dirección de entrega.');
            return;
        }

        // 2. Validar TODO antes de procesar
        $this->validarSolo(['nombres', 'apellidos', 'correo']);
        $this->validate(['paymentProof' => 'nullable|image|max:5120']);
        $this->validarVerificacionPago();

        $direccion = $this->direccionEfectiva();

        // 2.1. Guardamos la captura de pago (si aplica) y el pedido en BD ANTES de armar el link de WhatsApp
        $proofPath = $this->paymentProof?->store('payment-proofs', 'public');
        $codigoVerificacion = $this->codigoVerificacionPago();
        $order = $this->guardarPedido($direccion, $codigoVerificacion, $proofPath);

        // Persistimos el consentimiento de promos en el perfil (una sola vez basta:
        // es un ratchet, nunca lo revertimos a false aquí) para que en la próxima
        // compra el checkbox ya no se muestre -- ver condicional en checkout.blade.php.
        if (Auth::check() && $this->acceptPromos) {
            Auth::user()->update(['wants_promotions' => true]);
        }

        // 3. Aquí es donde definimos tu número de WhatsApp
        $numeroWhatsApp = '51993648437';

        // 3. Empezamos a armar el mensaje
        $mensaje = "*NUEVO PEDIDO*\n\n";

        $mensaje .= "*Datos del Cliente:*\n";
        $mensaje .= "👤 Nombre: {$this->nombres} {$this->apellidos}\n";
        if ($this->correo)  $mensaje .= "✉️ Correo: {$this->correo}\n";
        if ($direccion['celular']) $mensaje .= "📞 Celular: {$direccion['celular']}\n";
        $mensaje .= "📍 Dirección: {$direccion['calle']} {$direccion['numero']}";
        if ($direccion['interior']) $mensaje .= ", {$direccion['interior']}";
        $mensaje .= ", {$direccion['distrito']}, {$direccion['provincia']}, {$direccion['departamento']}\n";

        $mensaje .= "\n*Detalle del Pedido:*\n";
        foreach ($this->cartItems as $item) {
            $varianteText = $item['variant'] ? " ({$item['variant']})" : "";
            $subtotalItem = number_format($item['price'] * $item['qty'], 2);
            $mensaje .= "▫️ {$item['qty']}x {$item['name']}{$varianteText} - S/ {$subtotalItem}\n";
        }

        $mensaje .= "\n*Resumen de Pago:*\n";
        if ($this->deliveryOption === 'retiro') {
            $punto = PickupPoint::find($this->selectedPickupPointKey);
            $nombrePunto = $punto->name ?? 'Punto de retiro';
            $mensaje .= "🏬 Recojo en tienda: {$nombrePunto} — disponible desde " . Carbon::parse($this->pickupDate)->format('d/m/Y') . "\n";
            $mensaje .= "🚚 Envío: Gratis\n";
        } else {
            $zonaTexto = $this->shippingZone ? " ({$this->shippingZone->name})" : '';
            $horarioTexto = $this->horarioLabel($this->deliveryTimeSlot) ? " de {$this->horarioLabel($this->deliveryTimeSlot)}" : '';
            $mensaje .= "🚚 Despacho programado{$zonaTexto} para el " . Carbon::parse($this->deliveryDate)->format('d/m/Y') . "{$horarioTexto}: S/ " . number_format($this->costoEnvio, 2) . "\n";
            if ($this->promocionEnvioGratis() > 0) {
                $mensaje .= "🎁 Promoción de envío GRATUITO: -S/ " . number_format($this->promocionEnvioGratis(), 2) . "\n";
            }
        }
        if ($this->couponDiscount > 0) {
            $mensaje .= "🏷️ Cupón ({$this->appliedCouponCode}): -S/ " . number_format($this->couponDiscount, 2) . "\n";
        }
        $mensaje .= "💰 *Total a Pagar: S/ " . number_format($this->total, 2) . "*\n";

        $metodo = strtoupper($this->metodoPago);
        $mensaje .= "💳 Método elegido: {$metodo}\n";
        if ($codigoVerificacion) {
            $etiquetaCodigo = $this->metodoPago === 'yape' ? 'Código de seguridad Yape' : 'Número de operación';
            $mensaje .= "🔑 {$etiquetaCodigo}: {$codigoVerificacion}\n";
        }
        if ($proofPath) {
            // El link de WhatsApp click-to-chat solo admite texto precargado (no adjunta
            // archivos), así que la captura viaja como URL pública dentro del mensaje.
            $mensaje .= "🧾 Captura del pago: " . asset('storage/' . $proofPath) . "\n";
        }
        $mensaje .= "\n";

        $mensaje .= "Adjunto mi voucher de pago para confirmar mi pedido. ¡Gracias!";

        // 4. Codificar el texto para que los espacios y saltos de línea funcionen en la URL
        $this->whatsappUrl = "https://api.whatsapp.com/send?phone={$numeroWhatsApp}&text=" . urlencode($mensaje);

        // Guardamos los datos para la pantalla de éxito ANTES de limpiar
        $this->savedCartItems = $this->cartItems;
        $this->savedTotal = $this->total;
        $this->savedCostoEnvio = $this->costoEnvio;
        $this->savedPromocionEnvio = $this->promocionEnvioGratis();
        $this->savedCouponDiscount = $this->couponDiscount;
        $this->savedCouponCode = $this->appliedCouponCode;
        $this->orderNumber = $order->number;
        $this->orderDate = date('d/m/Y');
        $this->orderStatus = $order->status;

        if ($this->deliveryOption === 'retiro') {
            $puntoRetiro = PickupPoint::find($this->selectedPickupPointKey);
            $this->savedDireccionLabel = 'Recojo en tienda';
            $this->savedDireccionValor = $puntoRetiro->name ?? 'Punto de retiro';
        } else {
            $this->savedDireccionLabel = 'Lo enviaremos a';
            $this->savedDireccionValor = trim("{$direccion['calle']} {$direccion['numero']}")
                . ($direccion['interior'] ? ", {$direccion['interior']}" : '')
                . ", {$direccion['distrito']}";
        }

        // Vaciamos el carrito
        $cartKeysVaciados = array_keys(session()->get('cart', []));
        $this->cartItems = [];
        $this->total = 0;
        session()->forget('cart');

        // Avisamos a CartCounter (navbar) y CartDrawer (panel lateral) que cada item ya
        // no existe -- mismo patrón que CartDrawer::clearCart() y
        // Checkout::removeCartItem(): sin esto, ambos siguen leyendo su copia en memoria
        // de la sesión (ya vacía en BD/sesión, pero no en su estado Livewire) y el
        // contador/drawer se quedan mostrando los productos ya comprados.
        foreach ($cartKeysVaciados as $cartKey) {
            $this->dispatch('removeFromCart', productId: $cartKey);
        }

        // Disparamos un evento para el contador de la navbar (opcional pero buena práctica)
        $this->dispatch('cart-updated');

        // Activamos la pantalla de éxito
        $this->isSuccess = true;

        // Avisamos al timeline padre (si estamos anidados en /carrito) para que avance a "¡Listo!"
        $this->dispatch('order-placed');

        // Disparamos el evento para intentar abrir WhatsApp automáticamente
        $this->dispatch('intento-abrir-whatsapp', link: $this->whatsappUrl);
    }

    private function guardarPedido(array $direccion, ?string $codigoVerificacion, ?string $proofPath): Order
    {
        return DB::transaction(function () use ($direccion, $codigoVerificacion, $proofPath) {
            $order = Order::create([
                'user_id' => Auth::id(),
                'number' => $this->generarNumeroOrden(),
                'total_price' => $this->total,
                'shipping_price' => $this->costoEnvio,
                'coupon_id' => $this->appliedCouponId,
                'coupon_code' => $this->appliedCouponCode,
                'discount_amount' => $this->couponDiscount,
                'payment_method' => $this->metodoPago,
                'payment_verification_code' => $codigoVerificacion,
                'payment_proof_path' => $proofPath,
                'status' => 'pending',
                'shipping_address' => trim("{$direccion['calle']} {$direccion['numero']}"),
                'shipping_district' => $direccion['distrito'],
                'shipping_reference' => $direccion['interior'],
                'shipping_department' => $direccion['departamento'],
                'shipping_province' => $direccion['provincia'],
                'delivery_type' => $this->deliveryOption,
                'pickup_point_key' => $this->deliveryOption === 'retiro' ? $this->selectedPickupPointKey : null,
                'delivery_date' => $this->deliveryOption === 'retiro' ? $this->pickupDate : $this->deliveryDate,
                'delivery_time_slot' => $this->deliveryOption === 'domicilio' ? $this->deliveryTimeSlot : null,
            ]);

            foreach ($this->cartItems as $item) {
                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'variant_name' => $item['variant'],
                    'quantity' => $item['qty'],
                    'unit_price' => $item['price'],
                ]);
            }

            if ($this->appliedCouponId) {
                Coupon::where('id', $this->appliedCouponId)->increment('times_used');
            }

            return $order;
        });
    }

    private function generarNumeroOrden(): string
    {
        do {
            $numero = 'OR-' . random_int(100000, 999999);
        } while (Order::where('number', $numero)->exists());

        return $numero;
    }
}
