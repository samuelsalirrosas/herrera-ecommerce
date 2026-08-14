<?php

namespace App\Livewire;

use App\Exceptions\InsufficientStockException;
use App\Livewire\Concerns\Toasts;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Services\Inventory\StockService;
use App\Support\ShippingFreeRules\ShippingFreeRuleResolver;
use App\Support\Ubigeo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Checkout extends Component
{
    use WithFileUploads;
    use Toasts;

    public $cartItems = [];
    public $total = 0;
    public $subtotal = 0;

    // Chequeo DURO de stock (ver StockService::checkCartStock()): solo se
    // llena cuando procesarPedido() lo revalida justo antes de crear el Order
    // y encuentra algún problema (el stock pudo cambiar desde que /carrito
    // hizo su chequeo suave -- ver CartComponent::$stockIssues). Mientras no
    // esté vacío, el botón "Finalizar pedido" queda deshabilitado y el Step 3
    // muestra el resumen de productos afectados con sus acciones
    // Eliminar/Ajustar (mismos métodos que /carrito, ver
    // ajustarACantidadDisponible() y removeCartItem() más abajo). Indexado
    // por cart_key, mismo criterio que $cartItems (ver loadCart()).
    public array $stockIssues = [];

    // "code" del PaymentMethod activo (ver App\Models\PaymentMethod) -- se
    // inicializa en mount() con el primero activo (por sort_order) porque los
    // métodos ya no son un set fijo hardcodeado, se gestionan desde Filament
    // (Ventas > Métodos de pago).
    public $metodoPago = null;

    // Verificación de pago (Step 3): dígitos del código que pide el método
    // activo (verification_code_length en PaymentMethod -- 3 para el código de
    // seguridad de Yape, 8 para un N° de operación bancaria, etc.), uno por
    // input -- ver handleOtpInput/handleOtpKeydown en checkout.blade.php. Se
    // redimensiona en updatedMetodoPago() al cambiar de método; vacío si el
    // método activo no pide código (ej. Plin).
    public array $verificationCode = [];
    public $paymentProof = null; // captura de pantalla, TemporaryUploadedFile

    // Etapa interna cuando se usa anidado dentro del timeline de /carrito:
    // 'entrega' (datos + dirección + envío) o 'pago' (método de pago).
    public string $stage = 'entrega';

    // Variables para la pantalla de éxito
    public $isSuccess = false;
    public $whatsappUrl = '';

    // Variables para guardar el resumen visual después de limpiar el carrito
    public $savedCartItems = [];
    public $savedSubtotal = 0;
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
    public $formReferencia = '';
    public $formCelular = '';
    public $formLabel = '';
    public $formFavorita = false;
    public $provinciasDisponibles = [];
    public $distritosDisponibles = [];

    // Id de la dirección que se está editando (ver editarDireccion()) -- reutiliza
    // el mismo formulario que "Agregar nueva dirección" (mismos $form*), null
    // cuando el formulario visible es para crear una dirección nueva.
    public $editingAddressId = null;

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

    // Cupón de descuento (Step 3 / pago). Se guarda solo el id + code + type
    // aplicados -- el descuento en soles se recalcula siempre desde BD (ver
    // calcularDescuentoCupon()) para revalidar vigencia/monto mínimo si el
    // carrito cambia después de aplicarlo. "appliedCouponType" solo se usa
    // para decidir el TEXTO de la tarjeta "cupón aplicado" (checkout.blade.php:
    // porcentaje muestra "20%", monto fijo muestra "S/ X.XX") -- no participa
    // de ningún cálculo.
    public $couponCode = '';
    public ?int $appliedCouponId = null;
    public ?string $appliedCouponCode = null;
    public ?string $appliedCouponType = null;
    // Valor CRUDO del cupón (20 para "20%", 1.5 para "S/ 1.50") -- distinto de
    // "couponDiscount", que ya es el monto en soles resultante de aplicarlo al
    // subtotal. Para tipo "percentage" la tarjeta muestra ESTE valor (el %),
    // no couponDiscount.
    public $appliedCouponValue = 0;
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

        // Pedido explícito: NINGÚN método de pago debe venir marcado por defecto al
        // llegar al Step 3 -- antes se preseleccionaba el primero de metodosPago()
        // (normalmente Yape). arrayVerificacionVacio(null) ya es null-safe (devuelve
        // []) -- updatedMetodoPago() (más abajo) redimensiona esto solo, la primera
        // vez real que el cliente elige un método (wire:model.live dispara el hook
        // igual en la transición de null -> un code).
        $this->metodoPago = null;
        $this->verificationCode = $this->arrayVerificacionVacio(null);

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

    /**
     * Métodos de pago activos, en el orden configurado desde Filament (Ventas >
     * Métodos de pago). Se consulta directo a BD (tabla chica, no vale la pena
     * cachearla en una propiedad pública -- eso obligaría a serializar los
     * modelos completos en el snapshot de Livewire en cada request).
     */
    protected function metodosPago()
    {
        return PaymentMethod::activosOrdenados();
    }

    /** El PaymentMethod correspondiente a $this->metodoPago, o null si ya no existe/está activo. */
    protected function metodoPagoActivo(): ?PaymentMethod
    {
        return $this->metodosPago()->firstWhere('code', $this->metodoPago);
    }

    /** Array de dígitos vacíos del tamaño que pide el método (o vacío si no pide código). */
    protected function arrayVerificacionVacio(?PaymentMethod $metodo): array
    {
        return $metodo?->verification_code_length
            ? array_fill(0, $metodo->verification_code_length, '')
            : [];
    }

    /**
     * Config mínima por método para el x-bind:disabled del botón "Finalizar
     * pedido" en checkout.blade.php -- se evalúa en el cliente (Alpine) contra
     * $wire.metodoPago para que reaccione al tipear sin esperar un roundtrip.
     */
    public function configPagoParaJs(): array
    {
        return $this->metodosPago()->mapWithKeys(fn(PaymentMethod $metodo) => [
            $metodo->code => [
                'requiresProof' => (bool) $metodo->requires_proof,
                'codeLength' => (int) ($metodo->verification_code_length ?? 0),
                'hasQr' => (bool) $metodo->has_qr,
            ],
        ])->all();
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

    /**
     * Quita un producto puntual del carrito -- de uso GENERAL (ver
     * CheckoutEntregaTest, lo usa para probar que vaciar el carrito desde
     * Checkout redirige a /carrito), no exclusivo de las Alertas Estáticas de
     * stock. Antes también lo llamaba el botón "Eliminar" del resumen
     * itemizado de $stockIssues, ya reemplazado por aceptarNuevoTotal() (ver
     * más abajo) -- ese caso puntual ya no pasa por acá.
     */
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

        $this->revalidarStock();
    }

    /**
     * Mensaje único de las "Alertas Estáticas" del Step 3 (ver $stockIssues/
     * revalidarStock() y el bloque "sobre el botón Finalizar pedido" en
     * checkout.blade.php) -- reemplaza al resumen itemizado que antes tenía
     * una fila + botón Eliminar/Ajustar POR producto: ahora es un solo texto
     * fijo según el escenario, con un solo botón "Actualizar"
     * (aceptarNuevoTotal()) que resuelve todo junto. null si no hay ningún
     * problema.
     *
     * 5 escenarios, en este orden de precedencia:
     * - mixto (al menos un 'out' Y al menos un 'partial')
     * - un solo 'out'
     * - varios 'out' (sin ningún 'partial')
     * - un solo 'partial'
     * - varios 'partial' (sin ningún 'out')
     */
    public function stockIssuesSummaryMessage(): ?string
    {
        if (empty($this->stockIssues)) {
            return null;
        }

        $out = collect($this->stockIssues)->filter(fn(array $issue) => $issue['status'] === 'out');
        $partial = collect($this->stockIssues)->filter(fn(array $issue) => $issue['status'] === 'partial');

        // Incluye la presentación/variante (ej. "Cafe Molido (500g)") cuando el
        // ítem la tiene -- sin esto, un carrito con 2 presentaciones distintas
        // del MISMO producto (una con stock, otra sin) mostraba el mismo
        // nombre para ambas y el cliente no podía saber cuál de las dos era
        // la afectada. Mismo criterio que ya usa procesarPedido() al armar el
        // mensaje de WhatsApp (ver $varianteText más abajo en este archivo).
        $nombreDe = function (string $cartKey): string {
            $item = collect($this->cartItems)->firstWhere('cart_key', $cartKey);
            $nombre = $item['name'] ?? 'un producto';
            $variante = $item['variant'] ?? null;

            return $variante ? "{$nombre} ({$variante})" : $nombre;
        };

        if ($out->isNotEmpty() && $partial->isNotEmpty()) {
            return 'El inventario de algunos productos cambió mientras realizabas tu compra.';
        }

        if ($out->count() === 1) {
            $nombre = $nombreDe($out->keys()->first());
            return "El producto {$nombre} se agotó temporalmente.";
        }

        if ($out->count() > 1) {
            return 'Algunos productos de tu carrito se agotaron temporalmente.';
        }

        if ($partial->count() === 1) {
            $key = $partial->keys()->first();
            $nombre = $nombreDe($key);
            $disponible = $partial[$key]['available'];
            return "Solo hay {$disponible} unidades disponibles de {$nombre}.";
        }

        return 'Ajustamos las cantidades de algunos productos debido a disponibilidad limitada.';
    }

    /**
     * Punto de entrada REAL del botón "Actualizar" del toast (ver
     * checkout.blade.php, listener de 'confirmar-nuevo-total-stock') --
     * revalida el stock EN VIVO antes de devolver nada: el toast es
     * persistente y puede llevar un buen rato en pantalla sin que nadie haya
     * vuelto a chequear (no hay polling), así que $stockIssues en ese
     * momento puede estar desactualizado (ej. alguien restockeó mientras el
     * cliente lo miraba). Sin este refresh ACÁ, el cliente terminaba
     * animando un fade-out y "aceptando" un problema que ya no existe --
     * bug real confirmado: el producto se quitaba del carrito igual, con
     * stock de sobra ya disponible.
     *
     * Si el problema se resolvió solo, revalidarStock() ya vació
     * $stockIssues y cerró el toast (dismissToast()) -- los arrays acá
     * vuelven vacíos, y checkout.blade.php simplemente no anima ni llama a
     * aceptarNuevoTotal() después (ver ese listener).
     */
    public function prepararAceptarNuevoTotal(): array
    {
        $this->revalidarStock();

        return [
            'outOfStockKeys' => $this->stockIssuesOutOfStockKeys(),
            'adjustments' => $this->stockIssuesAdjustmentsParaJs(),
            'totales' => $this->stockIssuesTotalesParaJs(),
        ];
    }

    /** cart_key de los ítems 'out' de $stockIssues -- checkout.blade.php los usa para animar el fade-out ANTES de llamar a aceptarNuevoTotal(). */
    public function stockIssuesOutOfStockKeys(): array
    {
        return collect($this->stockIssues)
            ->filter(fn(array $issue) => $issue['status'] === 'out')
            ->keys()
            ->all();
    }

    /**
     * [cart_key => ['qty' => int, 'subtotal' => float]] de los ítems
     * 'partial' de $stockIssues -- el valor FINAL (post-ajuste) al que
     * checkout.blade.php anima el "odómetro" de cantidad/precio ANTES de
     * llamar a aceptarNuevoTotal() (el server ya sabe hacia dónde va, no
     * hace falta esperar la respuesta para saber qué animar).
     */
    public function stockIssuesAdjustmentsParaJs(): array
    {
        $adjustments = [];

        foreach ($this->stockIssues as $cartKey => $issue) {
            if ($issue['status'] !== 'partial') {
                continue;
            }

            $item = collect($this->cartItems)->firstWhere('cart_key', $cartKey);

            if (! $item) {
                continue;
            }

            $adjustments[$cartKey] = [
                'qty' => $issue['available'],
                'subtotal' => round($item['price'] * $issue['available'], 2),
            ];
        }

        return $adjustments;
    }

    /**
     * Subtotal/Descuento/Total que RESULTARÍAN si $stockIssues se resolviera
     * ahora mismo (quitando los 'out', ajustando los 'partial' a su
     * $issue['available']) -- SIN tocar $this->cartItems/session todavía (esa
     * mutación real la hace aceptarNuevoTotal(), recién después de la
     * animación). checkout.blade.php anima el Subtotal/Descuento/Total
     * generales del resumen EN PARALELO con el fade-out/odómetro de cada fila
     * afectada (mismo helper animarNumeroCheckout() del lado del cliente, ver
     * el <script> del final) -- para eso necesita saber el valor final ANTES
     * de que el servidor recalcule de verdad, mismo motivo que ya tienen
     * stockIssuesOutOfStockKeys()/stockIssuesAdjustmentsParaJs().
     *
     * Reusa las MISMAS fórmulas que loadCart()/calcularTotal() (incluyendo
     * envioGratisPromoActiva vía ShippingFreeRuleResolver y el cupón vía
     * calcularDescuentoCupon(), ambos sensibles al subtotal) para no duplicar
     * esa lógica ni arriesgar que diverja -- corre sobre una copia temporal
     * de $this->cartItems y restaura el estado real del componente antes de
     * retornar, así esta "vista previa" no deja ningún efecto secundario.
     */
    public function stockIssuesTotalesParaJs(): array
    {
        if (empty($this->stockIssues)) {
            return [
                'subtotal' => $this->totalProductosOriginal(),
                'descuento' => round($this->totalProductosOriginal() - $this->subtotal, 2),
                'total' => $this->total,
            ];
        }

        $cartItemsReales = $this->cartItems;
        $subtotalReal = $this->subtotal;
        $envioGratisPromoActivaReal = $this->envioGratisPromoActiva;
        $couponDiscountReal = $this->couponDiscount;
        $totalReal = $this->total;

        $itemsSimulados = collect($cartItemsReales)
            ->map(function (array $item) {
                $issue = $this->stockIssues[$item['cart_key']] ?? null;

                if (! $issue) {
                    return $item;
                }

                if ($issue['status'] === 'out') {
                    return null;
                }

                $item['qty'] = $issue['available'];

                return $item;
            })
            ->filter()
            ->values()
            ->all();

        $this->cartItems = $itemsSimulados;
        $this->subtotal = collect($itemsSimulados)->sum(fn (array $item) => $item['price'] * $item['qty']);
        $this->envioGratisPromoActiva = ShippingFreeRuleResolver::envioGratisAplica($this->cartItems, $this->subtotal);
        $this->calcularTotal();

        $resultado = [
            'subtotal' => $this->totalProductosOriginal(),
            'descuento' => round($this->totalProductosOriginal() - $this->subtotal, 2),
            'total' => $this->total,
        ];

        $this->cartItems = $cartItemsReales;
        $this->subtotal = $subtotalReal;
        $this->envioGratisPromoActiva = $envioGratisPromoActivaReal;
        $this->couponDiscount = $couponDiscountReal;
        $this->total = $totalReal;

        return $resultado;
    }

    /**
     * Botón "Actualizar" de las Alertas Estáticas (ver
     * stockIssuesSummaryMessage()): resuelve TODOS los problemas de
     * $stockIssues de una sola vez -- ya no hay Eliminar/Ajustar por fila
     * (reemplaza a los antiguos removeCartItem()/ajustarACantidadDisponible()
     * de este componente, que ya no tienen ningún botón que los llame). 'out'
     * se quita del carrito, 'partial' se ajusta a $issue['available'] (mismo
     * criterio que ya usaban esos métodos, ahora en lote).
     *
     * El cliente ya animó el fade-out/odómetro ANTES de llamar a esto (ver
     * checkout.blade.php) -- para cuando esta respuesta llega, esos números
     * ya venían corriendo hacia acá, así que el morph de Livewire no debería
     * sentirse como un salto.
     */
    public function aceptarNuevoTotal()
    {
        if (empty($this->stockIssues)) {
            return;
        }

        // Re-chequea el stock EN VIVO antes de actuar -- $this->stockIssues
        // puede venir de un toast que lleva un rato en pantalla (no hay
        // polling, ver revalidarStock()): el problema pudo haberse resuelto
        // solo (alguien restockeó, o la reserva de otro cliente venció)
        // mientras el cliente seguía mirando la pantalla. Bug real
        // confirmado sin este refresh: el método actuaba sobre el
        // diagnóstico VIEJO y sacaba del carrito un producto que en ESE
        // momento ya tenía stock de sobra, solo porque no lo tenía cuando el
        // toast se disparó por primera vez -- "la alerta se queda pegada" (o
        // peor, el producto desaparece) aunque el stock ya esté bien.
        // prepararAceptarNuevoTotal() (llamado desde checkout.blade.php
        // ANTES de animar) ya hace este mismo refresh -- este de acá es una
        // segunda red de seguridad por si aceptarNuevoTotal() se llega a
        // invocar de otra forma en el futuro sin pasar por ese primero.
        $this->revalidarStock();

        if (empty($this->stockIssues)) {
            return;
        }

        $cart = session()->get('cart', []);

        foreach ($this->stockIssues as $cartKey => $issue) {
            if (! isset($cart[$cartKey])) {
                continue;
            }

            if ($issue['status'] === 'out') {
                unset($cart[$cartKey]);
                $this->dispatch('removeFromCart', productId: $cartKey);
            } else {
                $cart[$cartKey]['qty'] = $issue['available'];
                $this->dispatch('updateCartQuantity', productId: $cartKey, qty: $issue['available']);
            }
        }

        session()->put('cart', $cart);
        $this->dispatch('cart-updated');

        $this->loadCart();

        // A propósito NO redirige a /carrito si el carrito quedó vacío (a
        // diferencia de removeCartItem(), una acción manual y puntual del
        // cliente sobre UN producto): todo el punto de esta acción es el
        // efecto de Desvanecimiento + Recálculo Post-Animación DENTRO del
        // mismo Step 3 (ver checkoutAnimarAjusteStock() en checkout.blade.php)
        // -- si el único producto del carrito era justo el agotado, un
        // redirect acá se lleva puesta la pantalla entera a mitad de la
        // animación, antes de que el cliente llegue a ver el Total ya
        // actualizado. Con el carrito vacío, este mismo Step 3 ya renderiza
        // "Productos (0)" y S/ 0.00 con normalidad -- procesarPedido() (el
        // único lugar donde de verdad importa que el carrito no esté vacío)
        // ya tiene su propio guard para ese caso.
        if (empty($this->cartItems)) {
            $this->revalidarStock();
            return;
        }

        // Re-sincroniza el hold de 10 min con el carrito YA ajustado -- libera
        // el excedente de las 'partial' (ya no se reserva la cantidad vieja,
        // más grande) y borra del todo lo que ya no está ('out'), en vez de
        // seguir reteniendo más inventario del que el carrito realmente pide
        // ahora. activarReservaTemporal() ya se protege sola de sobre-reservar,
        // así que es seguro llamarla de nuevo acá.
        $this->activarReservaTemporal();

        $this->revalidarStock();
    }

    /** dedupeKey del toast persistente de la Alerta Estática de stock -- ver revalidarStock()/dismissToast(). */
    private const STOCK_ISSUE_TOAST_KEY = 'stock-issue';

    /**
     * Chequeo DURO de stock (ver $stockIssues): recalcula el stock disponible
     * de cada item del carrito contra el punto de venta que realmente se va
     * a descontar si el pedido se confirma (mismo StockService::resolveLocation()
     * que usa sellForOrder() más abajo) -- a diferencia del chequeo suave de
     * /carrito (CartComponent::$stockIssues), acá SÍ hay un punto puntual
     * resuelto porque el cliente ya pasó por Entrega. Llena $this->stockIssues
     * y también lo retorna, para poder usarlo directo en el `if` de
     * procesarPedido() sin tener que leer la propiedad aparte.
     *
     * Único punto de entrada de $stockIssues -- irAPago(), procesarPedido(),
     * aceptarNuevoTotal() y removeCartItem() pasan todos por acá, así que
     * también es el único lugar que necesita disparar/cerrar la Alerta
     * Estática (ver Toasts::toast()/dismissToast()): un toast PERSISTENTE
     * (duration: 0, sin X -- dismissible: false) mientras siga habiendo
     * algún problema, con "Actualizar" como única acción -- y se
     * cierra solo cuando este mismo método encuentra el carrito ya sin
     * problemas (dedupeKey 'stock-issue' evita apilar un segundo toast si el
     * cliente reintenta "Finalizar pedido" con el mismo problema sin
     * resolver, ver toast-container.blade.php).
     */
    private function revalidarStock(): array
    {
        $stockService = app(StockService::class);
        $pickupPoint = $stockService->resolveLocation($this->deliveryOption, $this->selectedPickupPointKey);
        // Retiro en una sucursal sin stock propio completa con la sede
        // central (ver StockService::resolveFallbackLocation()) -- null para
        // "domicilio" o cuando la sucursal elegida YA ES la sede.
        $fallbackPickupPoint = $stockService->resolveFallbackLocation($this->deliveryOption, $pickupPoint);

        $items = [];
        foreach ($this->cartItems as $item) {
            $product = Product::find($item['product_id']);

            if ($product) {
                $items[] = [
                    'key' => $item['cart_key'],
                    'product' => $product,
                    'variant' => $item['variant'],
                    'qty' => $item['qty'],
                ];
            }
        }

        $this->stockIssues = $stockService->checkCartStock($items, $pickupPoint, $this->reservationToken(), $fallbackPickupPoint);

        if (empty($this->stockIssues)) {
            $this->dismissToast(self::STOCK_ISSUE_TOAST_KEY);
        } else {
            // Str::after($msg, '⚠️ ') es un no-op si el mensaje no arranca con
            // ese emoji (devuelve el string tal cual) -- defensivo por si
            // stockIssuesSummaryMessage() vuelve a incluirlo en el futuro: acá
            // no debe repetirse, el toast ya tiene su propio ícono de
            // advertencia en el chip (mismo criterio que ya se aplicó para no
            // repetir .cart-stock-alert-icon en el bloque que este toast
            // reemplazó).
            // placement: 'inline' -- este aviso queda ANCLADO justo sobre el
            // botón "Finalizar pedido" (ver checkout.blade.php), no flotando
            // arriba del viewport como el resto de los toasts: es la acción
            // que bloquea, así que tiene que verse pegado a ella, no en un
            // lugar aparte de la pantalla que el cliente puede no notar.
            $this->toast(
                variant: 'warning',
                title: 'Cambios en tu pedido',
                description: Str::after($this->stockIssuesSummaryMessage(), '⚠️ '),
                actionLabel: 'Actualizar',
                actionEvent: 'confirmar-nuevo-total-stock',
                duration: 0,
                dismissible: false,
                dedupeKey: self::STOCK_ISSUE_TOAST_KEY,
                placement: 'inline',
            );
        }

        return $this->stockIssues;
    }

    /**
     * Identificador estable del hard lock de ESTA sesión de checkout (ver
     * StockService::reserveCart()/releaseReservation()) -- session()->getId()
     * en vez de generar un token propio: ya es único por visitante y estable
     * entre recargas de página de la misma sesión, así una recarga en medio
     * del Step 3 no genera un segundo hold que termine compitiendo contra el
     * primero (ambos "son" la misma persona).
     */
    private function reservationToken(): string
    {
        return session()->getId();
    }

    /**
     * Segundos restantes del hard lock activo de esta sesión -- 0 si no hay
     * ninguno (recién entrando a Pago sin haber llamado a irAPago() todavía,
     * ya expiró, o se liberó). La vista (checkout.blade.php) solo LEE este
     * valor como semilla inicial del countdown -- el conteo hacia abajo en sí
     * corre en el cliente (Alpine, con setInterval) para no necesitar un
     * roundtrip al servidor cada segundo.
     */
    public function stockReservationSecondsRemaining(): int
    {
        $expiresAt = app(StockService::class)->reservationExpiresAt($this->reservationToken());

        // reservationExpiresAt() ya solo devuelve reservas activas (expires_at
        // futuro, ver StockReservation::scopeActive()), así que $expiresAt
        // acá siempre debería estar por delante de "ahora" -- isFuture() es
        // solo una guarda defensiva contra el margen de milisegundos entre esa
        // consulta y este cálculo (evita un diffInSeconds() absoluto sobre una
        // fecha que, por ese margen, ya pasó a estar en el pasado).
        return $expiresAt && $expiresAt->isFuture() ? now()->diffInSeconds($expiresAt) : 0;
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
        return collect($this->cartItems)->sum(fn(array $item) => $item['original_price'] * $item['qty']);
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
            $this->appliedCouponType = null;
            $this->appliedCouponValue = 0;
            return 0;
        }

        // "appliedCouponType"/"appliedCouponValue" se refrescan acá (no solo en
        // aplicarCupon()) por si la propiedad se hidrata desde un snapshot
        // viejo sin esos campos.
        $this->appliedCouponType = $coupon->type;
        $this->appliedCouponValue = $coupon->value;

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
        $this->appliedCouponType = $coupon->type;
        $this->appliedCouponValue = $coupon->value;
        $this->couponCode = '';
        $this->calcularTotal();
    }

    /**
     * Texto de "Ganaste un descuento de ..." de la tarjeta de cupón aplicado
     * (checkout.blade.php) -- porcentaje muestra el % tal cual ("20%"), monto
     * fijo muestra el monto en soles ya limitado al subtotal ("S/ 1.50"). Solo
     * feedback visual, no participa de ningún cálculo de totales.
     */
    public function cuponDescuentoTexto(): string
    {
        if ($this->appliedCouponType === 'percentage') {
            // rtrim quita ceros/punto sobrantes -- "20,00" -> "20", pero
            // "12,50" se mantiene igual (un cupón de 12.5% es un caso real).
            $valor = rtrim(rtrim(number_format((float) $this->appliedCouponValue, 2), '0'), '.');
            return "{$valor}%";
        }

        return 'S/ ' . number_format((float) $this->couponDiscount, 2);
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
        $this->appliedCouponType = null;
        $this->appliedCouponValue = 0;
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
     * requires_proof exige la captura de pantalla, verification_code_length
     * exige esa cantidad de dígitos (ver App\Models\PaymentMethod) -- antes esto
     * era un if/else fijo por 'yape'/'plin'/'bcp'/'bbva', ahora sale de la config
     * del método guardada en BD.
     */
    protected function validarVerificacionPago(): void
    {
        $metodo = $this->metodoPagoActivo();

        if (! $metodo) {
            $this->addError('metodoPago', 'Selecciona un método de pago.');
            throw \Illuminate\Validation\ValidationException::withMessages($this->getErrorBag()->toArray());
        }

        if ($metodo->requires_proof && ! $this->paymentProof) {
            $this->addError('paymentProof', 'Debes subir una captura de pantalla del pago.');
        }

        if ($metodo->verification_code_length && count(array_filter($this->verificationCode, fn($d) => $d !== '')) < $metodo->verification_code_length) {
            $this->addError('verificationCode', "Ingresa el código completo ({$metodo->verification_code_length} dígitos).");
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

        // El panel "Elegir otra dirección" se colapsa arriba (showAddressSwitcher =
        // false) y el card encoge de golpe, pero el scroll del navegador se queda
        // donde estaba -- si el usuario había scrolleado hasta el fondo de la
        // grilla de direcciones, se queda mirando contenido de más abajo (o vacío)
        // en vez de volver a ver "Información de entrega". Mismo mecanismo que
        // 'order-placed' (ver window.addEventListener en checkout.blade.php).
        $this->dispatch('address-selected');
    }

    public function updatedDeliveryOption()
    {
        $this->recalcularCostoEnvio();
    }

    // Al cambiar de método de pago se descarta la verificación ya ingresada
    // (código y/o captura) del método anterior, para no enviarla por error
    // asociada al método nuevo -- y se redimensiona el array de dígitos al
    // tamaño que pide el método nuevo (0 si no pide código, ej. Plin).
    public function updatedMetodoPago()
    {
        $this->verificationCode = $this->arrayVerificacionVacio($this->metodoPagoActivo());
        $this->paymentProof = null;
        $this->resetErrorBag(['paymentProof', 'verificationCode']);
    }

    /** Código de verificación ingresado en el Step 3. Null si el método activo no pide código (ej. Plin). */
    protected function codigoVerificacionPago(): ?string
    {
        $metodo = $this->metodoPagoActivo();

        if (! $metodo || ! $metodo->verification_code_length) {
            return null;
        }

        return implode('', $this->verificationCode);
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
        $this->formReferencia = '';
        $this->formCelular = Auth::user()->phone ?? '';
        $this->formLabel = '';
        $this->formFavorita = false;
        $this->provinciasDisponibles = [];
        $this->distritosDisponibles = [];
        $this->editingAddressId = null;
    }

    public function toggleAddressSwitcher()
    {
        $this->showAddressSwitcher = ! $this->showAddressSwitcher;
    }

    /**
     * Botón "Cancelar" del formulario de "Agregar/Editar dirección" -- descarta
     * los cambios sin guardar nada y vuelve a la vista normal de Entrega
     * (resumen + "Elegir otra dirección"), sin pasar por guardarNuevaDireccion().
     *
     * Dos casos según cómo se llegó al formulario:
     * - Editando una dirección existente (editarDireccion()): selectedAddressId
     *   nunca se tocó, sigue apuntando a la misma dirección de antes -- alcanza
     *   con reconfirmarla, sin recargar nada de BD.
     * - Agregando una nueva (updatedSelectedAddressId() con "__new__", o el
     *   estado inicial de un usuario sin direcciones): selectedAddressId ya
     *   quedó en null, no hay nada que restaurar -- mismo fallback
     *   (favorita ?? primera) que ya usa cargarDireccionesGuardadas() en el
     *   resto del componente (ver eliminarDireccion()).
     */
    public function cancelarFormularioDireccion(): void
    {
        $this->resetFormDireccion();

        if ($this->selectedAddressId && $this->hasSavedAddresses) {
            $this->addressConfirmed = true;
            return;
        }

        $this->cargarDireccionesGuardadas();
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
            $datos = [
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
                'referencia' => $this->formReferencia ?: null,
                'celular' => $this->formCelular,
                'es_favorita' => $this->formFavorita,
            ];

            // editingAddressId viene de editarDireccion() -- mismo formulario que
            // "Agregar nueva dirección", pero actualiza en vez de crear cuando se
            // llegó acá editando una dirección existente.
            if ($this->editingAddressId) {
                $address = Address::where('user_id', Auth::id())->findOrFail($this->editingAddressId);
                $address->actualizarParaUsuario($datos);
            } else {
                $address = Address::crearParaUsuario(Auth::id(), $datos);
            }

            $this->cargarDireccionesGuardadas();
            $this->selectedAddressId = $address->id;
        }

        $this->editingAddressId = null;
        $this->addressConfirmed = true;
        $this->recalcularEntregaDesdeDireccion();
    }

    /**
     * Precarga el formulario de dirección (el mismo de "Agregar nueva dirección")
     * con los datos de una dirección guardada, para editarla en vez de crear una
     * nueva -- ver editingAddressId y la rama correspondiente en
     * guardarNuevaDireccion(). Verifica ownership (user_id) antes de tocar nada:
     * mismo criterio defensivo que el resto de este componente con Auth::check().
     */
    public function editarDireccion($addressId): void
    {
        if (! Auth::check()) {
            return;
        }

        $address = Address::where('user_id', Auth::id())->find($addressId);

        if (! $address) {
            return;
        }

        $this->editingAddressId = $address->id;
        $this->formDepartamentoId = $address->departamento_id;
        $this->formDepartamentoNombre = $address->departamento_nombre;
        $this->provinciasDisponibles = Ubigeo::provinciasDe($address->departamento_id);
        $this->formProvinciaId = $address->provincia_id;
        $this->formProvinciaNombre = $address->provincia_nombre;
        $this->distritosDisponibles = Ubigeo::distritosDe($address->provincia_id);
        $this->formDistritoId = $address->distrito_id;
        $this->formDistritoNombre = $address->distrito_nombre;
        $this->formCalle = $address->calle;
        $this->formNumero = $address->numero;
        $this->formInterior = $address->interior ?? '';
        $this->formReferencia = $address->referencia ?? '';
        $this->formCelular = $address->celular;
        $this->formLabel = $address->label;
        $this->formFavorita = $address->es_favorita;

        // Reutiliza el formulario de "Agregar nueva dirección" -- mismo mecanismo
        // que seleccionar "__new__" en updatedSelectedAddressId().
        $this->addressConfirmed = false;
        $this->showAddressSwitcher = false;
    }

    /**
     * Elimina una dirección guardada del usuario. A diferencia de
     * cargarDireccionesGuardadas() (que SIEMPRE reasigna selectedAddressId a la
     * favorita/primera), acá solo se reasigna si la eliminada era justo la
     * seleccionada -- si no, el usuario se queda viendo la misma dirección que
     * ya tenía elegida, aunque haya borrado otra de la lista.
     */
    public function eliminarDireccion($addressId): void
    {
        if (! Auth::check()) {
            return;
        }

        $address = Address::where('user_id', Auth::id())->find($addressId);

        if (! $address) {
            return;
        }

        $eraLaSeleccionada = $this->selectedAddressId && (int) $this->selectedAddressId === $address->id;
        $address->delete();

        $this->userAddresses = Auth::user()->addresses()->get();
        $this->hasSavedAddresses = $this->userAddresses->isNotEmpty();

        if (! $this->hasSavedAddresses) {
            // Sin direcciones guardadas: mismo estado que un usuario nuevo, vuelve
            // al formulario de "Agregar nueva dirección".
            $this->resetFormDireccion();
            $this->selectedAddressId = null;
            $this->addressConfirmed = false;
            $this->showAddressSwitcher = false;
            return;
        }

        if ($eraLaSeleccionada) {
            $default = $this->userAddresses->firstWhere('es_favorita', true) ?? $this->userAddresses->first();
            $this->selectedAddressId = $default->id;
            $this->recalcularEntregaDesdeDireccion();
        }

        // Se queda con el panel abierto -- el usuario acaba de actuar sobre la
        // lista, tiene sentido que la siga viendo (con la dirección ya sin la
        // eliminada) en vez de que se cierre de golpe.
        $this->showAddressSwitcher = true;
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
                'referencia' => $address->referencia,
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
            'referencia' => $this->formReferencia,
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

        $linea .= ", {$direccion['distrito']}";

        if (! empty($direccion['referencia'])) {
            $linea .= " — Ref: {$direccion['referencia']}";
        }

        return $linea;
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
    // "Ir a pagar": el hard lock de 10 min del inventario YA está activo desde
    // que el cliente hizo clic en "Ir a pagar"/"Continuar" en /carrito (ver
    // CartComponent::activarReservaInicial()) -- acá activarReservaTemporal()
    // no lo crea desde cero, lo RENUEVA (mismo token, mismo reemplazo de la
    // fila anterior) contra el punto de venta real ya conocido (antes, en
    // /carrito, se reservó contra un punto por defecto sin tener todavía la
    // dirección/opción de entrega). Ver la Etiqueta del Temporizador en
    // checkout.blade.php, que solo corre visualmente durante $stage === 'pago'.
    public function irAPago()
    {
        if (! $this->addressConfirmed) {
            $this->addError('addressConfirmed', 'Debes guardar o seleccionar una dirección de entrega.');
            return;
        }

        $this->validarSolo(['nombres', 'apellidos', 'correo']);

        $this->activarReservaTemporal();

        // Chequeo DURO al entrar a Pago (antes solo corría al hacer clic en
        // "Finalizar pedido") -- así $stockIssues llega poblado desde el
        // primer render del Step 3, y el bloqueo visual + funcional de la
        // columna de QR/verificación/subida (ver checkout.blade.php) aparece
        // de inmediato si el stock cambió, en vez de recién al intentar
        // confirmar. activarReservaTemporal() de arriba ya se protege sola de
        // sobre-reservar (min con lo disponible), así que el orden entre
        // ambas llamadas no afecta la reserva en sí -- esta solo llena
        // $stockIssues para la vista.
        $this->revalidarStock();

        $this->stage = 'pago';
        $this->dispatch('checkout-stage-changed', stage: 'pago');
    }

    /**
     * Re-arma el hold de TODO el carrito actual en el punto de venta ya
     * resuelto (mismo StockService::resolveLocation() que
     * revalidarStock()/sellForOrder() -- el punto de entrega/retiro ya se
     * conoce en este momento, el cliente ya pasó por Entrega). Reemplaza a la
     * reserva inicial de /carrito (mismo reservationToken() -- ver
     * StockService::reserveCart(), borra cualquier fila previa del mismo
     * token antes de crear las nuevas), ahora con el punto de venta real en
     * vez del de relleno con el que se creó allá -- PERO el cronómetro NO se
     * reinicia (keepExistingExpiry: true): sigue siendo el mismo hold de 10
     * min que arrancó en /carrito, solo se refrescan las filas/cantidades.
     * Sin punto de venta resoluble (instalación sin ninguna sede marcada), no
     * reserva nada en vez de bloquear el avance -- misma tolerancia que ya
     * tiene sellForOrder() para ese mismo caso de configuración incompleta.
     */
    private function activarReservaTemporal(): void
    {
        $stockService = app(StockService::class);
        $pickupPoint = $stockService->resolveLocation($this->deliveryOption, $this->selectedPickupPointKey);

        if (! $pickupPoint) {
            return;
        }

        // Retiro en una sucursal sin stock propio completa con la sede
        // central -- mismo criterio que revalidarStock(), así el hold
        // refleja exactamente lo que sellForOrder() va a descontar de cada
        // punto al confirmar (ver StockService::resolveFallbackLocation()).
        $fallbackPickupPoint = $stockService->resolveFallbackLocation($this->deliveryOption, $pickupPoint);

        $items = [];
        foreach ($this->cartItems as $item) {
            $product = Product::find($item['product_id']);

            if ($product) {
                $items[] = [
                    'product' => $product,
                    'variant' => $item['variant'],
                    'qty' => $item['qty'],
                ];
            }
        }

        // keepExistingExpiry: true -- Entrega -> Pago renueva el CONTENIDO
        // del hold (punto de retiro real ya resuelto) pero no debe reiniciar
        // el cronómetro que el cliente ya viene viendo desde /carrito.
        $stockService->reserveCart($this->reservationToken(), $items, $pickupPoint, StockService::RESERVATION_MINUTES, $fallbackPickupPoint, keepExistingExpiry: true);
    }

    // Se dispara desde volverAEntrega() y también al hacer clic en el nodo
    // "Entrega" del timeline superior (ver CartComponent::goToStep). Libera el
    // hard lock del Step 3 -- ya no está "activo" el temporizador, no tiene
    // sentido seguir reteniendo el inventario mientras el cliente corrige
    // algo de Entrega (si vuelve a "Ir a pagar", se reactiva desde cero).
    #[On('go-to-entrega')]
    public function volverAEntrega()
    {
        app(StockService::class)->releaseReservation($this->reservationToken());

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

        // 2.2. Chequeo DURO de stock (ver $stockIssues): el chequeo suave de
        // /carrito pudo quedar desactualizado (otro cliente compró lo mismo,
        // el admin ajustó stock desde Filament, etc.) entre que se cargó la
        // página y este clic. Revalida ANTES de subir la captura de pago o
        // crear nada -- si hay problema, no se sube el archivo ni se toca la
        // BD. A propósito NO se usa addError() acá (a diferencia del resto
        // de este método): $stockIssues ya tiene su propio resumen dedicado
        // en checkout.blade.php (itemizado, con Eliminar/Ajustar por fila) --
        // un addError('cartItems', ...) genérico ahí arriba solo duplicaría
        // el mismo mensaje sin agregar nada.
        if (! empty($this->revalidarStock())) {
            return;
        }

        // Chequeo DURO de arriba ya excluye el propio hold (ver
        // reservationToken() en revalidarStock()) -- si pasó, hay stock real
        // + reservado propio suficiente. El hold en sí se libera más abajo,
        // recién cuando sellForOrder() ya descontó el saldo real dentro de
        // guardarPedido() -- nunca antes, para no dejar una ventana donde
        // otro cliente pueda colarse justo entre liberar y vender.

        // 2.1. Guardamos la captura de pago (si aplica) y el pedido en BD ANTES de armar el link de WhatsApp
        $proofPath = $this->paymentProof?->store('payment-proofs', 'public');
        $codigoVerificacion = $this->codigoVerificacionPago();

        try {
            $order = $this->guardarPedido($direccion, $codigoVerificacion, $proofPath);
        } catch (InsufficientStockException $e) {
            // guardarPedido() descuenta el stock dentro de la misma transacción que
            // crea el Order/OrderItems (ver StockService::sellForOrder) -- si no
            // alcanza, la transacción entera se revierte (nada quedó persistido) y
            // acá solo mostramos el motivo, mismo patrón addError() que el resto de
            // este método.
            $this->addError('cartItems', $e->getMessage());

            return;
        }

        // El pedido ya existe y sellForOrder() (dentro de guardarPedido(), en
        // la misma transacción) ya descontó el saldo real -- el hold temporal
        // del Step 3 deja de tener sentido, se libera antes de seguir armando
        // el mensaje de WhatsApp/la pantalla de éxito.
        app(StockService::class)->releaseReservation($this->reservationToken());

        // Persistimos el consentimiento de promos en el perfil (una sola vez basta:
        // es un ratchet, nunca lo revertimos a false aquí) para que en la próxima
        // compra el checkbox ya no se muestre -- ver condicional en checkout.blade.php.
        if (Auth::check() && $this->acceptPromos) {
            Auth::user()->update(['wants_promotions' => true]);
        }

        // 3. Aquí es donde definimos tu número de WhatsApp
        $numeroWhatsApp = '51993648437';

        // 3. Empezamos a armar el mensaje
        $mensaje = "*NUEVO PEDIDO*\n";
        $mensaje .= "🧾 N° de Pedido: {$order->number}\n\n";

        $mensaje .= "*Datos del Cliente:*\n";
        if (Auth::check() && Auth::user()->doc_number) {
            $etiquetaDoc = $this->etiquetaDocumento(Auth::user()->doc_type);
            $mensaje .= "🪪 {$etiquetaDoc}: " . Auth::user()->doc_number . "\n";
        }
        $mensaje .= "👤 Nombre: {$this->nombres} {$this->apellidos}\n";
        if ($this->correo)  $mensaje .= "✉️ Correo: {$this->correo}\n";
        if ($direccion['celular']) $mensaje .= "📞 Celular: {$direccion['celular']}\n";
        // Solo el registro por correo pide DNI/RUC/Pasaporte hoy -- quienes
        // completaron el onboarding vía Google no tienen este dato, así que la
        // línea se omite en vez de mostrar "DNI: " vacío (mismo criterio que ya
        // usa OrderResource::infolist() en Filament, placeholder "—").

        $mensaje .= "📍 Dirección: {$direccion['calle']} {$direccion['numero']}";
        if ($direccion['interior']) $mensaje .= ", {$direccion['interior']}";
        $mensaje .= ", {$direccion['distrito']}, {$direccion['provincia']}, {$direccion['departamento']}\n";
        if (! empty($direccion['referencia'])) $mensaje .= "📌 Referencia: {$direccion['referencia']}\n";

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

        $metodoActivo = $this->metodoPagoActivo();
        $metodo = strtoupper($metodoActivo->name ?? $this->metodoPago);
        $mensaje .= "💳 Método elegido: {$metodo}\n";
        if ($codigoVerificacion) {
            $etiquetaCodigo = $metodoActivo?->verification_code_label ?: 'Código de verificación';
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
        // "savedSubtotal" != "savedTotal" -- bug real: el winstate mostraba
        // $savedTotal (el total YA con envío/promo/cupón aplicados) en la fila
        // "Subtotal" también, así que con cualquier envío/promo/cupón esa fila
        // quedaba mal (subtotal debe ser SOLO la suma de productos, sin envío
        // ni descuentos).
        $this->savedCartItems = $this->cartItems;
        $this->savedSubtotal = $this->subtotal;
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
                . ", {$direccion['distrito']}"
                . (! empty($direccion['referencia']) ? " — Ref: {$direccion['referencia']}" : '');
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
                'shipping_address' => trim("{$direccion['calle']} {$direccion['numero']}" . ($direccion['interior'] ? ", {$direccion['interior']}" : '')),
                'shipping_district' => $direccion['distrito'],
                'shipping_reference' => $direccion['referencia'] ?? null,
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

            // Descuenta el stock de cada item ANTES de confirmar la transacción --
            // si algún item no tiene stock suficiente, esto lanza
            // InsufficientStockException y revierte TODO lo de arriba (Order,
            // OrderItems, el increment del cupón de abajo nunca ocurre), así el
            // checkout nunca deja un pedido persistido sin su stock descontado.
            // Ver StockService::sellForOrder / procesarPedido() (quien atrapa la
            // excepción y la muestra al cliente).
            app(StockService::class)->sellForOrder($order->load('items'));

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

    /**
     * Mismo mapeo de OrderResource::docTypeLabel() -- no se reusa esa (protected
     * static de un Resource de Filament) para no acoplar este componente público
     * a una clase del panel admin; son 3 líneas, duplicarlas es más barato que
     * ese acoplamiento.
     */
    private function etiquetaDocumento(?string $tipo): string
    {
        return match ($tipo) {
            'DNI' => 'DNI',
            'RUC' => 'RUC',
            'PASAPORTE' => 'Pasaporte',
            default => 'Documento',
        };
    }
}
