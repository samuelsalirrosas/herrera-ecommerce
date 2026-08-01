<?php

namespace App\Livewire;

use App\Models\Product;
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
        $this->orphanNotice = null;
        $orphanedNames = [];
        // Solo para el resolver de envío gratis (ver abajo) -- no se manda a la vista.
        $shippingRuleItems = [];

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

                $qty = (int) ($data['qty'] ?? 1);
                $subtotal = $price * $qty;
                $this->cartTotal += $subtotal;

                // Armamos un arreglo limpio para mandarlo a la vista HTML
                $this->cartItems[] = [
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
                    'qty' => $data['qty'],
                    'subtotal' => $subtotal
                ];

                $shippingRuleItems[] = ['tiene_envio_gratis' => $product->tieneEnvioGratis()];
            }
        }

        $this->envioGratisAplica = ShippingFreeRuleResolver::envioGratisAplica($shippingRuleItems, $this->cartTotal);

        if (!empty($orphanedNames)) {
            session()->put('cart', $sessionCart);

            $this->orphanNotice = count($orphanedNames) === 1
                ? __('carrito.orphan_single', ['name' => $orphanedNames[0]])
                : __('carrito.orphan_multiple', ['names' => implode(', ', $orphanedNames)]);
        }
    }

    // Aumentar o disminuir la cantidad desde la página del carrito
    public function updateQuantity($cartId, $action)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$cartId])) {
            if ($action === 'increase') {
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

        $this->step = 2;
    }

    // AuthModal dispara este evento tanto tras login como tras completar onboarding.
    // Solo avanzamos el timeline si el login/onboarding fue disparado desde este botón.
    #[On('auth-updated')]
    public function onAuthUpdated()
    {
        if ($this->checkoutPending && Auth::check() && Auth::user()->hasCompletedOnboarding()) {
            $this->checkoutPending = false;
            $this->step = 2;
        }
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