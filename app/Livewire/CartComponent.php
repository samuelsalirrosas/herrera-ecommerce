<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\Inventory\StockService;
use App\Support\ShippingFreeRules\ShippingFreeRuleResolver;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

class CartComponent extends Component
{
    public $cartItems = [];
    public $cartTotal = 0;
    public $orphanNotice = null;

    // Chequeo SUAVE de stock (ver StockService::availableQuantity()): corre en
    // cada loadCart(), sin punto de venta resuelto todavía (el cliente recién
    // va a elegir cómo recibe el pedido en el Step 2) -- es una alerta
    // temprana, no la validación final. El chequeo DURO real (el que de
    // verdad puede bloquear la creación del pedido) vive en
    // Checkout::procesarPedido(), justo antes de crear el Order. Indexado
    // por cart_id, mismo criterio que $cartItems (ver loadCart()).
    //
    // A diferencia de antes, 'partial' ya NO requiere que el cliente haga clic
    // en "Ajustar" -- loadCart() baja la cantidad al máximo real disponible
    // apenas la detecta (ver bucle principal más abajo), así que cuando esta
    // alerta llega a la vista es solo informativa ("Máximo disponible: X").
    // 'out' (sin stock) sigue sin autoajuste posible -- no hay a qué cantidad
    // bajar, el cliente decide si lo quita o espera con "Avisarme".
    public array $stockIssues = [];

    // cart_id (misma key cruda de session('cart'), puede ser int o string según
    // el producto tenga variante o no -- ver explode() en loadCart()) del primer
    // ítem sin stock ('out') en $cartItems, una vez que loadCart() ya los movió
    // al final de la lista. Null si no hay ninguno. Sin type-hint a propósito:
    // un ?string forzaría PHP a castear un cart_id entero a string acá, y la
    // vista comparte esta comparación con === contra $item['cart_id']
    // (sin castear) -- con tipos distintos esa comparación nunca sería true.
    // Solo sirve para que la vista sepa dónde insertar el subtítulo
    // "No disponibles para esta compra".
    public $firstOutOfStockCartId = null;

    // Suma de precios "de lista" (sin descuento) de todos los items -- para el
    // renglón "Subtotal" del resumen. $discountTotal es la resta contra
    // $cartTotal (ya con descuento aplicado) -- mismo criterio que CartDrawer.
    public $originalTotal = 0;
    public $discountTotal = 0;

    // true si el carrito ya califica para envío gratis según las reglas activas
    // (mismo ShippingFreeRuleResolver que usa Checkout::envioGratisPromoActiva
    // para la línea "Promoción de envío GRATUITO" -- una sola fuente de verdad).
    public bool $envioGratisAplica = false;

    // Paso del timeline: 1 Carro, 2 Entrega, 3 Pago, 4 ¡Listo!
    // #[Locked]: solo estos métodos del servidor pueden cambiarlo, nunca el cliente
    // directamente -- importante porque el paso 2+ renderiza <livewire:checkout />,
    // que en /checkout está detrás de middleware auth+onboarding.completed.
    #[Locked]
    public int $step = 1;

    // Se activa al pedir login/onboarding desde "Proceder al pago", para que el
    // listener de auth-updated sepa que debe avanzar el timeline (y no lo haga
    // ante cualquier login incidental hecho desde el navbar mientras se ve /carrito).
    #[Locked]
    public bool $checkoutPending = false;

    public function mount()
    {
        $this->loadCart();
    }

    // El botón dice "Proceder al Pago" solo cuando de verdad falta un paso de
    // onboarding conocido (usuario logueado sin completarlo); en cualquier otro
    // caso -- invitado, o ya completado -- dice "Continuar".
    public function getCheckoutButtonLabelProperty(): string
    {
        if (Auth::check() && ! Auth::user()->hasCompletedOnboarding()) {
            return __('carrito.checkout_button_proceed');
        }

        return __('carrito.checkout_button_continue');
    }

    // Esta función lee la sesión y arma el carrito con datos reales de la BD.
    // También escucha los mismos eventos que CartCounter/CartDrawer para que
    // /carrito se refresque si el carrito cambia desde el drawer u otro lugar
    // mientras esta página ya está montada (antes solo se cargaba en mount()).
    #[On('addToCart')]
    #[On('updateCartQuantity')]
    #[On('removeFromCart')]
    public function loadCart()
    {
        $sessionCart = session()->get('cart', []);
        $this->cartItems = [];
        $this->cartTotal = 0;
        $this->originalTotal = 0;
        $this->orphanNotice = null;
        $this->stockIssues = [];
        $this->firstOutOfStockCartId = null;
        $orphanedNames = [];
        // true si algún ítem 'partial' se autoajustó y hay que persistir la
        // sesión al final del método (ver bucle principal más abajo).
        $sessionNeedsSave = false;
        // Solo para el resolver de envío gratis (ver abajo) -- no se manda a la vista.
        $shippingRuleItems = [];
        // Los ítems 'out' (sin stock) se arman aparte y se agregan al final de
        // $cartItems (ver cierre del método) -- nunca se intercalan con los
        // disponibles, para que la vista pueda separarlos bajo el subtítulo
        // "No disponibles para esta compra" sin tener que reordenar nada ella misma.
        $availableCartItems = [];
        $outOfStockCartItems = [];
        $stockService = app(StockService::class);

        foreach ($sessionCart as $cartId => $data) {
            // Separamos el ID del producto y el nombre de la variante usando el guion "-"
            $parts = explode('-', $cartId, 2);
            $productId = $parts[0];
            $variantNameSinEspacios = isset($parts[1]) ? $parts[1] : null;

            // Buscamos el producto real en la BD (con principalBadges/secundarioBadges
            // precargados para <x-product-info-block>, igual que /tienda y el panel de Categorías)
            $product = Product::with(['principalBadges', 'secundarioBadges'])->find($productId);

            if ($product) {
                $displayVariant = null;
                $matchedVariant = null;

                // Si el producto tiene variantes y el carrito guardó una, buscamos su precio real
                if ($variantNameSinEspacios && $product->variants) {
                    foreach ($product->variants as $variant) {
                        // Comparamos sin espacios, tal como lo guardaste en ProductDetail
                        if (str_replace(' ', '', $variant['name']) === $variantNameSinEspacios) {
                            $matchedVariant = $variant;
                            $displayVariant = $variant['name']; // Recuperamos el nombre con espacios
                            break;
                        }
                    }
                }

                if ($product->hasVariants() && !$matchedVariant) {
                    if (count($product->variants) === 1) {
                        // Una sola presentación: no hay ambigüedad real, se autoresuelve
                        // (cubre cart_id guardados antes de que este producto tuviera
                        // variantes, o con la variante desde entonces renombrada).
                        $matchedVariant = $product->variants[0];
                        $displayVariant = $matchedVariant['name'];
                    } else {
                        // Item huérfano: el producto tiene 2+ variantes y este item del carrito
                        // no matchea ninguna (se agregó al carrito antes de que existieran, o la
                        // variante fue renombrada/eliminada desde entonces). No hay forma de saber
                        // cuál quiso el usuario -- se descarta en vez de caer a Product::basePriceInfo(),
                        // que leería la columna legacy "price" y mostraría un precio incorrecto.
                        unset($sessionCart[$cartId]);
                        $orphanedNames[] = $product->name;
                        $this->dispatch('removeFromCart', productId: $cartId);
                        continue;
                    }
                }

                // Precio con descuento ya aplicado (individual de la variante, uniforme del producto, o del precio base)
                $priceDetails = $matchedVariant
                    ? $product->variantPriceInfo($matchedVariant)
                    : $product->basePriceInfo();
                $price = $priceDetails['effective'];

                $requestedQty = (int) ($data['qty'] ?? 1);
                // Chequeo suave por ítem (ver comentario en la propiedad $stockIssues):
                // sin punto de venta resuelto todavía, se suma el stock de todos los
                // puntos activos -- mismo criterio que antes tenía StockService::checkCartStock().
                //
                // excludeReservationToken = session()->getId(): desde que existe la
                // reserva inicial de activarReservaInicial() (se activa al salir de
                // /carrito hacia Entrega, ver irAlCheckout()), esta MISMA sesión puede
                // tener un hold activo sobre este producto si el cliente avanzó y
                // retrocedió al carrito. Sin excluirlo, ese hold propio se restaría
                // contra sí mismo (ver StockService::availableQuantity()) y el cliente
                // vería una alerta falsa de "sin stock" sobre algo que él mismo ya
                // tiene apartado -- el objetivo es mostrarlo disponible con su
                // cantidad reservada, no bloquearlo.
                $available = $stockService->availableQuantity($product, $displayVariant, null, session()->getId());
                $qty = $requestedQty;
                $status = null;

                if ($available <= 0) {
                    $status = 'out';
                } elseif ($available < $requestedQty) {
                    $status = 'partial';
                    // Autoajuste: a diferencia de 'out' (nada que ofrecer), acá SÍ hay
                    // una cantidad real que el cliente puede comprar -- se baja el
                    // stepper solo, sin esperar un clic manual, y se persiste en sesión
                    // para que el resto del flujo (CartCounter/CartDrawer/Checkout) ya
                    // vea la cantidad corregida.
                    $qty = $available;
                    $sessionCart[$cartId]['qty'] = $qty;
                    $sessionNeedsSave = true;
                    $this->dispatch('updateCartQuantity', productId: $cartId, qty: $qty);
                } elseif ($available === $requestedQty) {
                    // Ya está en el tope real (llegó así de un autoajuste anterior en
                    // esta misma sesión, o el cliente agregó exactamente lo último que
                    // quedaba) -- sigue siendo 'partial' en CADA loadCart(), no solo la
                    // vez que se detectó el desajuste. Bug real que esto corrige: el
                    // dispatch('updateCartQuantity') de la rama de arriba es un evento
                    // que ESTE MISMO componente también escucha (#[On('updateCartQuantity')]
                    // -> loadCart(), ver arriba de la clase) -- el navegador se lo reenvía
                    // a sí mismo y dispara un loadCart() extra casi inmediato. En ese
                    // segundo llamado $requestedQty ya viene de la sesión YA ajustada
                    // (=== $available), así que sin esta rama la condición de arriba
                    // dejaba de cumplirse y la alerta "Máximo disponible: X" desaparecía
                    // sola a los pocos instantes -- no por un timer real, pero se sentía
                    // igual. Con esto la alerta se mantiene mientras el ítem siga topado,
                    // y solo se apaga cuando de verdad deja de estarlo (se repone stock
                    // por encima de $qty, se quita el ítem, etc).
                    $status = 'partial';
                }

                if ($status) {
                    $this->stockIssues[$cartId] = [
                        'status' => $status,
                        'available' => $available,
                        'requested' => $requestedQty,
                    ];
                }

                $subtotal = $price * $qty;
                $originalSubtotal = $priceDetails['has_discount'] ? $priceDetails['original'] * $qty : $subtotal;
                $this->cartTotal += $subtotal;
                $this->originalTotal += $originalSubtotal;

                // Armamos un arreglo limpio para mandarlo a la vista HTML
                $itemData = [
                    'cart_id' => $cartId,
                    'product_id' => $product->id,
                    'product' => $product,
                    'name' => $product->name,
                    'image'   => $product->image ? 'storage/' . $product->image : 'images/producto-cafe.png',
                    'variant' => $displayVariant,
                    'price' => $price,
                    // Misma forma que Product::catalogPriceInfo() (from/price/original), para
                    // <x-product-info-block :price-info="...">. 'from' siempre false: la línea
                    // del carrito ya tiene un precio puntual resuelto, nunca un rango "Desde".
                    'price_info' => [
                        'from' => false,
                        'price' => $price,
                        'original' => $priceDetails['has_discount'] ? $priceDetails['original'] : null,
                    ],
                    'qty' => $qty,
                    'subtotal' => $subtotal
                ];

                if ($status === 'out') {
                    $outOfStockCartItems[] = $itemData;
                } else {
                    $availableCartItems[] = $itemData;
                }

                $shippingRuleItems[] = ['tiene_envio_gratis' => $product->tieneEnvioGratis()];
            }
        }

        // Los sin-stock siempre al final, bajo su propio subtítulo en la vista
        // (ver $firstOutOfStockCartId) -- nunca intercalados con los disponibles.
        $this->cartItems = array_merge($availableCartItems, $outOfStockCartItems);
        $this->firstOutOfStockCartId = $outOfStockCartItems[0]['cart_id'] ?? null;

        $this->discountTotal = $this->originalTotal - $this->cartTotal;
        $this->envioGratisAplica = ShippingFreeRuleResolver::envioGratisAplica($shippingRuleItems, $this->cartTotal);

        if (!empty($orphanedNames)) {
            $this->orphanNotice = count($orphanedNames) === 1
                ? __('carrito.orphan_single', ['name' => $orphanedNames[0]])
                : __('carrito.orphan_multiple', ['names' => implode(', ', $orphanedNames)]);
        }

        // Un solo write a la sesión al final del método -- cubre tanto los
        // huérfanos removidos como los ítems 'partial' autoajustados (ver bucle
        // principal), en vez de dos escrituras separadas.
        if (!empty($orphanedNames) || $sessionNeedsSave) {
            session()->put('cart', $sessionCart);
        }
    }

    // Aumentar o disminuir la cantidad desde la página del carrito
    public function updateQuantity($cartId, $action)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$cartId])) {
            if ($action === 'increase') {
                // Respaldo server-side del botón "+" deshabilitado en <x-cart-qty-pill>
                // cuando el ítem tiene stock parcial (ver $stockIssues/loadCart()): si ya
                // se llegó al máximo real disponible, no se suma más -- por si igual
                // llega un wire:click con el botón "debería" estar deshabilitado
                // (DevTools, estado de Livewire desfasado, etc.).
                $issue = $this->stockIssues[$cartId] ?? null;
                if ($issue && $cart[$cartId]['qty'] >= $issue['available']) {
                    return;
                }

                $cart[$cartId]['qty']++;
            } elseif ($action === 'decrease' && $cart[$cartId]['qty'] > 1) {
                $cart[$cartId]['qty']--;
            }

            // Guardamos la nueva cantidad en la sesión
            session()->put('cart', $cart);

            // Avisamos a la barra de navegación (CartCounter) para que actualice la burbuja roja
            $this->dispatch('updateCartQuantity', productId: $cartId, qty: $cart[$cartId]['qty']);
            
            // Recargamos los cálculos
            $this->loadCart();
        }
    }

    // Eliminar el producto completamente del carrito
    public function removeItem($cartId)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$cartId])) {
            unset($cart[$cartId]);
            session()->put('cart', $cart);

            // Le avisamos a tu CartCounter que este item ya no existe
            $this->dispatch('removeFromCart', productId: $cartId);

            $this->loadCart();
        }
    }

    // Vacía el carrito de una sola vez. Reusa el evento "removeFromCart" ya
    // sincronizado (uno por cada item que había) en vez de inventar un evento
    // nuevo -- así CartCounter/CartDrawer/los botones circulares de /tienda se
    // actualizan exactamente igual que si el usuario los hubiera quitado uno
    // por uno.
    public function clearCart()
    {
        $cart = session()->get('cart', []);
        session()->forget('cart');

        foreach (array_keys($cart) as $cartId) {
            $this->dispatch('removeFromCart', productId: $cartId);
        }

        $this->loadCart();
    }

    // Botón "Proceder al pago": si falta login u onboarding, abre el modal
    // sin salir de /carrito; si ya está todo listo, avanza el timeline al paso Entrega.
    // No se pasa "intended" al modal a propósito: así AuthModal no hace un redirect de
    // página completa al terminar, solo cierra y dispara auth-updated (ver onAuthUpdated).
    public function irAlCheckout()
    {
        // A propósito NO hay un guard acá para $stockIssues: el problema de
        // stock es una preocupación aparte del login/onboarding (ver el
        // @disabled($stockIssues) del botón en la vista, que sí lo bloquea
        // visualmente) -- un invitado con un item sin stock en el carrito
        // igual debe poder loguearse/completar su onboarding con normalidad;
        // el chequeo que de verdad importa (y bloquea en serio, sin poder
        // saltárselo desde DevTools) es el DURO de Checkout::procesarPedido(),
        // justo antes de crear el pedido.
        if (! Auth::check()) {
            $this->checkoutPending = true;
            $this->dispatch('open-login-modal');
            return;
        }

        if (! Auth::user()->hasCompletedOnboarding()) {
            $user = Auth::user();
            [$nombres, $apellidos] = array_pad(explode(' ', $user->name, 2), 2, '');

            $this->checkoutPending = true;
            $this->dispatch(
                'open-onboarding-modal',
                nombres: $nombres,
                apellidos: $apellidos,
                celular: $user->phone ?? '',
                phoneCountryCode: $user->phone_country_code ?? '+51',
                fechaNacimiento: $user->birth_date?->format('Y-m-d') ?? '',
            );
            return;
        }

        // Respaldo server-side del @disabled($firstOutOfStockCartId !== null)
        // del botón en la vista -- por si igual llega un wire:click con el
        // botón "debería" estar deshabilitado (estado de Alpine desfasado,
        // DevTools, etc.). Va DESPUÉS de los checks de login/onboarding a
        // propósito: ese gate es una preocupación aparte, un invitado con un
        // item sin stock igual debe poder loguearse con normalidad (ver
        // onAuthUpdated(), que retoma el mismo avance tras cerrar el modal
        // -- no repite este guard, el chequeo que de verdad bloquea la
        // compra es el DURO de Checkout::procesarPedido()).
        //
        // Solo 'out' bloquea acá, no cualquier $stockIssues: un ítem
        // 'partial' ya fue autoajustado por loadCart() al máximo real
        // disponible (ver ese método) y se queda marcado a propósito para
        // que la alerta informativa no desaparezca -- bloquear el avance por
        // eso dejaría un carrito 100% comprable atascado para siempre.
        if ($this->firstOutOfStockCartId !== null) {
            return;
        }

        // "Reserva extendida desde el inicio del checkout": el hold de 10 min
        // arranca ACÁ, no recién al llegar a Pago (ver activarReservaInicial()
        // y StockService::reserveCart()) -- así el inventario ya queda
        // apartado a nombre de esta sesión mientras completa Entrega/Pago, y
        // si retrocede a /carrito en el medio (ver loadCart(), que excluye su
        // propio token) no se auto-bloquea con una falsa alerta de stock.
        $this->activarReservaInicial();

        $this->step = 2;
    }

    // AuthModal dispara este evento tanto tras login como tras completar onboarding.
    // Solo avanzamos el timeline si el login/onboarding fue disparado desde este botón.
    #[On('auth-updated')]
    public function onAuthUpdated()
    {
        if ($this->checkoutPending && Auth::check() && Auth::user()->hasCompletedOnboarding()) {
            $this->checkoutPending = false;
            // Mismo motivo que en irAlCheckout() -- este es el otro punto de
            // entrada al paso Entrega (login/onboarding completado desde el
            // modal en vez de estarlo ya al hacer clic en "Ir a pagar").
            $this->activarReservaInicial();
            $this->step = 2;
        }
    }

    /**
     * Aparta (o renueva) el hold de 10 min de TODO el carrito actual -- ver
     * StockService::reserveCart(). Se llama al salir de /carrito hacia
     * Entrega (irAlCheckout()/onAuthUpdated()), ANTES de que el cliente haya
     * elegido cómo recibe el pedido, así que no hay todavía un punto de venta
     * puntual como el que sí conoce Checkout::activarReservaTemporal() (esa
     * usa StockService::resolveLocation() con la dirección/opción de entrega
     * real) -- reserva contra el punto de venta por defecto (headquarters/
     * is_default, mismo fallback que ya usa resolveLocation() sin punto
     * puntual). Cuando el cliente llega a "Ir a pagar" en Entrega,
     * Checkout::irAPago() renueva esta misma reserva (mismo reservationToken())
     * ya contra el punto de venta real -- nunca conviven dos holds del mismo
     * token, reserveCart() reemplaza la fila anterior.
     *
     * Sin punto de venta resoluble (instalación sin ninguna sede marcada), no
     * reserva nada en vez de bloquear el avance -- misma tolerancia que ya
     * tiene Checkout::activarReservaTemporal()/sellForOrder() para ese mismo
     * caso de configuración incompleta.
     */
    private function activarReservaInicial(): void
    {
        $stockService = app(StockService::class);
        // 'domicilio' (cualquier valor != 'retiro' alcanza) fuerza el fallback
        // de headquarters/is_default de resolveLocation() -- todavía no existe
        // un pickup_point_key puntual elegido en este punto del flujo.
        $pickupPoint = $stockService->resolveLocation('domicilio', null);

        if (! $pickupPoint) {
            return;
        }

        $items = collect($this->cartItems)
            ->map(fn (array $item) => [
                'product' => $item['product'],
                'variant' => $item['variant'],
                'qty' => $item['qty'],
            ])
            ->all();

        if (empty($items)) {
            return;
        }

        $stockService->reserveCart($this->reservationToken(), $items, $pickupPoint, StockService::RESERVATION_MINUTES);
    }

    /**
     * Identificador estable del hold de ESTA sesión -- session()->getId() en
     * vez de un token propio: ya es único por visitante, estable entre
     * recargas, y es EL MISMO que usa Checkout::reservationToken() (misma
     * sesión HTTP, ambos Livewire components conviven en la misma página de
     * /carrito) -- así una reserva creada acá es reconocible/renovable desde
     * Checkout sin coordinación extra.
     */
    private function reservationToken(): string
    {
        return session()->getId();
    }

    /**
     * Segundos restantes del hold de ESTA sesión -- 0 si no hay ninguno
     * (todavía no se hizo clic en "Ir a pagar", ya expiró, o se liberó).
     * Mismo método que Checkout::stockReservationSecondsRemaining() (ver ahí
     * el porqué de isFuture() como guarda defensiva) -- CartComponent necesita
     * su propia copia porque /carrito (Step 1) renderiza la Etiqueta del
     * Temporizador de forma independiente al componente Checkout anidado (que
     * solo existe a partir de Step 2, ver cart-component.blade.php). La vista
     * solo LEE este valor como semilla inicial del countdown -- el conteo
     * hacia abajo en sí corre en el cliente (Alpine, con setInterval).
     */
    public function stockReservationSecondsRemaining(): int
    {
        $expiresAt = app(StockService::class)->reservationExpiresAt($this->reservationToken());

        return $expiresAt && $expiresAt->isFuture() ? now()->diffInSeconds($expiresAt) : 0;
    }

    // El componente Checkout anidado (paso Entrega/Pago) avisa aquí cuando cambia
    // de etapa interna, para mantener el timeline sincronizado.
    #[On('checkout-stage-changed')]
    public function onCheckoutStageChanged($stage)
    {
        $this->step = $stage === 'pago' ? 3 : 2;
    }

    // Clic en un nodo ya completado del timeline superior: única forma de
    // retroceder (ya no hay botón "Volver" dentro del paso de Pago). Nunca
    // permite adelantar, y se bloquea tras finalizar la compra (paso 4),
    // porque el carrito ya quedó vacío y Checkout::mount() redirigiría.
    public function goToStep(int $target): void
    {
        if ($target >= $this->step || $this->step >= 4) {
            return;
        }

        if ($target === 1) {
            $this->step = 1;

            // Re-hidrata $cartItems/$stockIssues/$firstOutOfStockCartId contra
            // el stock REAL antes de volver a pintar el Paso 1 -- sin esto, la
            // vista seguía mostrando la foto de stock que tenía la última vez
            // que loadCart() corrió (mount() inicial, o el último
            // addToCart/updateCartQuantity/removeFromCart), que puede ya estar
            // desactualizada si el stock cambió mientras el cliente avanzó
            // hasta Pago (Step 3) y retrocedió -- antes solo se corregía con
            // un F5 manual. loadCart() ya es idempotente/segura de llamar de
            // nuevo (recalcula todo desde session('cart') + BD), así que no
            // hace falta un método aparte solo para este caso.
            $this->loadCart();
            return;
        }

        // Pide al Checkout anidado que regrese su etapa interna a "entrega";
        // él mismo actualiza $step a 2 vía el evento checkout-stage-changed.
        $this->dispatch('go-to-entrega');
    }

    #[On('order-placed')]
    public function onOrderPlaced()
    {
        $this->step = 4;
    }

    #[Layout('layouts.app')]
    public function render()
    {
        $recommendedProducts = Product::where('is_active', true)
            ->with(['principalBadges', 'secundarioBadges'])
            ->inRandomOrder()
            ->take(10)
            ->get();

        return view('livewire.cart-component', [
            'recommendedProducts' => $recommendedProducts,
        ]);
    }
}