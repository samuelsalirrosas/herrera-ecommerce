<?php

namespace App\Services\Inventory;

use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockReservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Única puerta de entrada para mutar inventario -- Checkout, OrderObserver y
 * las acciones de Filament (StockResource, StocksRelationManager) pasan
 * siempre por acá, nadie escribe en "stocks"/"stock_movements" directo. Cada
 * mutación queda registrada en el ledger (stock_movements) además de
 * actualizar el saldo cacheado (stocks.quantity) -- ver StockMovement, es
 * append-only a propósito.
 */
class StockService
{
    /**
     * Duración por defecto del hard lock de inventario (ver reserveCart()) --
     * un solo lugar para el número: antes vivía como const privada duplicada
     * en Checkout, y CartComponent ahora también la necesita (la reserva
     * inicial se activa desde /carrito, ver CartComponent::activarReservaInicial()),
     * así que sube acá para que ambos Livewire components la compartan sin
     * repetir el "10 * 60" en dos lugares.
     */
    public const RESERVATION_MINUTES = 10;

    /**
     * Crea (sin pisar) una fila en 0 por cada variante del producto en cada
     * punto de venta activo. Se llama desde Product::saved() -- así, tanto
     * un producto nuevo como uno al que se le agrega una variante quedan con
     * sus filas de stock listas para recibir la primera "Entrada".
     */
    public function initializeForProduct(Product $product): void
    {
        $pickupPoints = PickupPoint::where('active', true)->get();

        foreach ($pickupPoints as $pickupPoint) {
            foreach ($product->variantNames() as $variantName) {
                $this->firstOrCreateStock($product->id, $pickupPoint->id, $variantName);
            }
        }
    }

    /**
     * Espejo de initializeForProduct(), pero recorriendo todos los productos
     * para UN punto de venta nuevo. Se llama desde PickupPoint::saved()
     * cuando ese punto queda activo.
     */
    public function initializeForPickupPoint(PickupPoint $pickupPoint): void
    {
        Product::query()->select(['id', 'variants'])->chunk(200, function ($products) use ($pickupPoint) {
            foreach ($products as $product) {
                foreach ($product->variantNames() as $variantName) {
                    $this->firstOrCreateStock($product->id, $pickupPoint->id, $variantName);
                }
            }
        });
    }

    private function firstOrCreateStock(int $productId, int $pickupPointId, string $variantName): Stock
    {
        return Stock::firstOrCreate([
            'product_id' => $productId,
            'pickup_point_id' => $pickupPointId,
            'variant_name' => $variantName,
        ], [
            'quantity' => 0,
            'low_stock_threshold' => 5,
        ]);
    }

    /**
     * Aplica un movimiento de stock (positivo o negativo) de forma atómica:
     * bloquea la fila (lockForUpdate), calcula el nuevo saldo y lo rechaza si
     * quedaría negativo -- nunca se permite stock negativo, ni siquiera en un
     * ajuste manual de conteo físico (ver StockResource, ahí "ajuste" ya
     * calcula el delta antes de llamar acá). Escribe el StockMovement en la
     * misma transacción, así que el ledger y el saldo cacheado nunca quedan
     * desincronizados.
     */
    public function adjust(
        Product $product,
        PickupPoint $pickupPoint,
        ?string $variantName,
        int $delta,
        string $type,
        ?string $reason = null,
        ?Order $order = null,
        ?int $userId = null,
    ): Stock {
        $variantName ??= '';

        return DB::transaction(function () use ($product, $pickupPoint, $variantName, $delta, $type, $reason, $order, $userId) {
            $stock = Stock::query()
                ->where('product_id', $product->id)
                ->where('pickup_point_id', $pickupPoint->id)
                ->where('variant_name', $variantName)
                ->lockForUpdate()
                ->first();

            if (! $stock) {
                $stock = $this->firstOrCreateStock($product->id, $pickupPoint->id, $variantName);
            }

            $newQuantity = $stock->quantity + $delta;

            if ($newQuantity < 0) {
                $nombreProducto = $product->getTranslation('name', 'es');
                $etiquetaVariante = $variantName !== '' ? " ({$variantName})" : '';

                throw new InsufficientStockException(
                    "No hay stock suficiente de {$nombreProducto}{$etiquetaVariante} en {$pickupPoint->name}. "
                    . "Disponible: {$stock->quantity}, solicitado: " . abs($delta) . '.'
                );
            }

            $stock->update(['quantity' => $newQuantity]);

            StockMovement::create([
                'product_id' => $product->id,
                'pickup_point_id' => $pickupPoint->id,
                'variant_name' => $variantName,
                'type' => $type,
                'quantity_change' => $delta,
                'quantity_after' => $newQuantity,
                'order_id' => $order?->id,
                'user_id' => $userId,
                'reason' => $reason,
            ]);

            return $stock->fresh();
        });
    }

    /**
     * Resuelve de qué punto de venta se descuenta/repone/valida algo: "retiro"
     * usa el punto puntual elegido (pickup_point_key); "domicilio" (o
     * cualquier otro caso sin punto propio) usa la sede marcada
     * is_headquarters (fallback is_default) -- mismo criterio de "sede
     * principal" que ya usa PickupPoint::resolverPara() en el resto de la
     * app. Null si no hay ningún punto resoluble (ej. instalación nueva
     * donde todavía no se marcó ninguna sede) -- ver sellForOrder() y
     * checkCartStock() para qué hace cada uno en ese caso.
     *
     * Recibe los valores sueltos (no un Order) para poder reutilizarse en
     * Checkout::procesarPedido() ANTES de que el Order exista todavía (ver
     * revalidación de stock ahí) -- resolveLocationForOrder() de abajo es
     * solo un atajo para cuando sí hay un Order ya creado.
     */
    public function resolveLocation(string $deliveryType, ?string $pickupPointKey): ?PickupPoint
    {
        if ($deliveryType === 'retiro' && $pickupPointKey) {
            return PickupPoint::find($pickupPointKey);
        }

        return PickupPoint::headquarters();
    }

    public function resolveLocationForOrder(Order $order): ?PickupPoint
    {
        return $this->resolveLocation($order->delivery_type, $order->pickup_point_key);
    }

    /**
     * Sede a la que "retiro" cae cuando la sucursal puntual elegida
     * (resolveLocation()) no tiene stock suficiente -- la sede marcada
     * is_headquarters (ver PickupPoint::headquarters()). "El producto sigue
     * apareciendo para retirar en esa sucursal, pero si no alcanza ahí se
     * completa con lo que hay en la sede central" es el comportamiento que
     * pidió el negocio (antes, con stock global sin dividir por punto de
     * venta, esto pasaba solo).
     *
     * Null para "domicilio" (resolveLocation() ya resuelve directo a la sede
     * central ahí, no hay una segunda capa de fallback que agregar) y cuando
     * la sucursal elegida YA ES la sede central (nada que sumarle a sí
     * misma). Recibe el $primary ya resuelto (no vuelve a resolverlo) para
     * poder compararlo por id.
     */
    public function resolveFallbackLocation(string $deliveryType, ?PickupPoint $primary): ?PickupPoint
    {
        if ($deliveryType !== 'retiro' || ! $primary) {
            return null;
        }

        $headquarters = PickupPoint::headquarters();

        return $headquarters && $headquarters->id !== $primary->id ? $headquarters : null;
    }

    /**
     * Stock disponible de un producto/variante puntual. Con $pickupPoint: el
     * saldo de ESE punto (mismo que descontaría adjust()/sellForOrder() ahí
     * -- lo usa el chequeo "duro" de Checkout::procesarPedido(), que ya
     * conoce el punto de entrega/retiro elegido). Sin $pickupPoint: la suma
     * en TODOS los puntos activos -- lo usa el chequeo "suave" de /carrito
     * (CartComponent), que corre ANTES de que el cliente elija cómo recibe
     * el pedido, así que no hay un punto puntual contra el cual comparar
     * todavía; sumar todos es la mejor aproximación disponible en ese
     * momento ("hay stock en algún punto de venta").
     *
     * Le resta las reservas ACTIVAS (ver StockReservation/reserveCart() --
     * hard lock de 10 min del Step 3 de Checkout) de OTRAS sesiones: el
     * saldo cacheado en "stocks.quantity" no se toca hasta la venta real
     * (sellForOrder()), así que sin esta resta un segundo cliente vería como
     * disponible algo que otro ya tiene apartado mientras paga. Sin
     * $pickupPoint (chequeo suave) se restan las reservas de TODOS los
     * puntos activos, mismo criterio que la suma de arriba.
     * $excludeReservationToken excluye la reserva de la sesión que está
     * preguntando (Checkout, una vez que ya reservó lo suyo) -- si no se
     * excluyera, un cliente vería SU PROPIO hold restando contra sí mismo.
     *
     * $fallbackPickupPoint (ver resolveFallbackLocation()): con $pickupPoint
     * puntual Y fallback, suma el stock de AMBOS puntos -- "retiro" en una
     * sucursal sin stock propio pero con stock en la sede central sigue
     * contando como disponible. Se ignora si $pickupPoint es null (el
     * chequeo suave ya suma TODOS los puntos activos, la sede central ya
     * está incluida ahí).
     */
    public function availableQuantity(Product $product, ?string $variantName, ?PickupPoint $pickupPoint = null, ?string $excludeReservationToken = null, ?PickupPoint $fallbackPickupPoint = null): int
    {
        $variantName ??= '';

        if ($pickupPoint) {
            $pickupPointIds = $fallbackPickupPoint
                ? [$pickupPoint->id, $fallbackPickupPoint->id]
                : [$pickupPoint->id];
        } else {
            $pickupPointIds = PickupPoint::where('active', true)->pluck('id')->all();
        }

        $raw = (int) Stock::query()
            ->where('product_id', $product->id)
            ->where('variant_name', $variantName)
            ->whereIn('pickup_point_id', $pickupPointIds)
            ->sum('quantity');

        $reserved = $this->reservedQuantity($product, $variantName, $pickupPointIds, $excludeReservationToken);

        return max(0, $raw - $reserved);
    }

    /**
     * Suma de reservas ACTIVAS (ver StockReservation::scopeActive()) de un
     * producto/variante en el/los punto(s) de venta dados, excluyendo el
     * token de quien pregunta.
     */
    private function reservedQuantity(Product $product, string $variantName, array $pickupPointIds, ?string $excludeReservationToken): int
    {
        $query = StockReservation::query()
            ->active()
            ->where('product_id', $product->id)
            ->where('variant_name', $variantName)
            ->whereIn('pickup_point_id', $pickupPointIds);

        if ($excludeReservationToken) {
            $query->where('reservation_token', '!=', $excludeReservationToken);
        }

        return (int) $query->sum('quantity');
    }

    /**
     * Compara cada item de carrito contra su stock disponible y devuelve
     * SOLO los que tienen problema, indexados por la key que el llamador les
     * dio (cart_id en CartComponent, cart_key en Checkout -- cada uno usa su
     * propia convención de nombre de columna, ver loadCart() de cada uno).
     * Única fuente de esta comparación -- CartComponent (chequeo suave, sin
     * $pickupPoint) y Checkout (chequeo duro, con el punto ya resuelto) la
     * llaman igual, para no reimplementar el "¿alcanza o no?" en dos lugares.
     *
     * $items: lista de ['key' => string, 'product' => Product, 'variant' => ?string, 'qty' => int]
     *
     * Retorna [key => ['status' => 'out'|'partial', 'available' => int, 'requested' => int]]
     * -- 'out' cuando no queda nada (available <= 0), 'partial' cuando queda
     * algo pero menos de lo pedido.
     *
     * $excludeReservationToken: ver availableQuantity() -- Checkout lo pasa
     * con su propio session()->getId() una vez que ya reservó lo suyo (Step
     * 3), para no restarse a sí mismo su propio hold.
     *
     * $fallbackPickupPoint: ver availableQuantity()/resolveFallbackLocation()
     * -- Checkout lo pasa cuando el punto elegido es "retiro" en una
     * sucursal, para que la comparación cuente también el stock de la sede
     * central.
     */
    public function checkCartStock(array $items, ?PickupPoint $pickupPoint = null, ?string $excludeReservationToken = null, ?PickupPoint $fallbackPickupPoint = null): array
    {
        $issues = [];

        foreach ($items as $item) {
            $available = $this->availableQuantity($item['product'], $item['variant'], $pickupPoint, $excludeReservationToken, $fallbackPickupPoint);

            if ($available < $item['qty']) {
                $issues[$item['key']] = [
                    'status' => $available <= 0 ? 'out' : 'partial',
                    'available' => $available,
                    'requested' => $item['qty'],
                ];
            }
        }

        return $issues;
    }

    /**
     * Activa (o renueva) el hard lock de 10 minutos de un carrito completo --
     * se llama desde Checkout::irAPago() justo al entrar al Step 3 (Pago), la
     * "activación" mencionada en el nombre de la feature. $token es
     * session()->getId() en la práctica (estable entre recargas de página de
     * la misma sesión, así una renovación no deja un hold viejo huérfano
     * contando en contra de la propia sesión -- ver el DELETE de abajo).
     *
     * Nunca reserva MÁS de lo que de verdad hay disponible en ese momento
     * (min($item['qty'], $available)) -- si alcanza menos de lo pedido, se
     * aparta lo que sí hay y el chequeo DURO de Checkout::procesarPedido()
     * (revalidarStock(), ya existente) es quien termina bloqueando/avisando
     * ese faltante con su propio resumen -- acá no se agrega un segundo
     * camino de bloqueo nuevo, solo se evita sobre-reservar.
     *
     * $items: misma forma que checkCartStock() -- ['key','product','variant','qty'].
     * Ítems que ya no tienen NADA disponible (available <= 0) no generan fila.
     *
     * $fallbackPickupPoint (ver resolveFallbackLocation()): si lo que pide el
     * item no alcanza en $pickupPoint solo, reserva el resto acá -- una
     * segunda fila en el mismo token/expiración, apuntando a la sede
     * central. Mismo criterio de "retiro completa con la sede central" que
     * availableQuantity()/checkCartStock() ya aplican al chequeo; acá se
     * refleja en el hold real para que sellForOrder() descuente exactamente
     * de donde este método apartó.
     */
    public function reserveCart(string $token, array $items, PickupPoint $pickupPoint, int $minutes = self::RESERVATION_MINUTES, ?PickupPoint $fallbackPickupPoint = null, bool $keepExistingExpiry = false): void
    {
        // Housekeeping oportunista: en vez de un comando programado aparte,
        // cada activación de barre lo ya vencido (de CUALQUIER token, no solo
        // el propio) -- las lecturas (scopeActive()) ya filtran por
        // expires_at igual, así que esto es solo para no dejar crecer la
        // tabla indefinidamente.
        StockReservation::where('expires_at', '<=', now())->delete();

        // $keepExistingExpiry: usado por Checkout::activarReservaTemporal()
        // (Entrega -> Pago) -- esa llamada re-resuelve el punto de retiro
        // real y por eso necesita recrear las filas, pero el cronómetro
        // visible al cliente ("Stock reservado por: mm:ss") es el MISMO hold
        // de 10 min que arrancó en /carrito (activarReservaInicial()) y no
        // debe reiniciarse solo por avanzar de step. Si hay una reserva
        // activa de este token, reusamos su expires_at; si no la hay
        // (primera activación real, o ya venció), no hay nada que preservar
        // y se arma una ventana nueva de $minutes como siempre.
        $existingExpiresAt = $keepExistingExpiry
            ? StockReservation::where('reservation_token', $token)->where('expires_at', '>', now())->max('expires_at')
            : null;

        // Reemplaza cualquier reserva previa de ESTE mismo token (re-entrar a
        // Pago, o Livewire re-ejecutando la acción) en vez de acumular filas
        // duplicadas -- una activación siempre refleja el carrito ACTUAL.
        StockReservation::where('reservation_token', $token)->delete();

        $expiresAt = $existingExpiresAt ? Carbon::parse($existingExpiresAt) : now()->addMinutes($minutes);

        foreach ($items as $item) {
            $variantName = $item['variant'] ?? '';
            $requested = (int) $item['qty'];

            $availablePrimary = $this->availableQuantity($item['product'], $variantName, $pickupPoint, $token);
            $qtyPrimary = min($requested, $availablePrimary);

            if ($qtyPrimary >= 1) {
                StockReservation::create([
                    'reservation_token' => $token,
                    'product_id' => $item['product']->id,
                    'variant_name' => $variantName,
                    'pickup_point_id' => $pickupPoint->id,
                    'quantity' => $qtyPrimary,
                    'expires_at' => $expiresAt,
                ]);
            }

            $pendiente = $requested - $qtyPrimary;

            if ($pendiente < 1 || ! $fallbackPickupPoint) {
                continue;
            }

            $availableFallback = $this->availableQuantity($item['product'], $variantName, $fallbackPickupPoint, $token);
            $qtyFallback = min($pendiente, $availableFallback);

            if ($qtyFallback >= 1) {
                StockReservation::create([
                    'reservation_token' => $token,
                    'product_id' => $item['product']->id,
                    'variant_name' => $variantName,
                    'pickup_point_id' => $fallbackPickupPoint->id,
                    'quantity' => $qtyFallback,
                    'expires_at' => $expiresAt,
                ]);
            }
        }
    }

    /**
     * Libera el hold completo de una sesión -- se llama al volver de Pago a
     * Entrega (Checkout::volverAEntrega(), ya no está "activo" el Step 3) y
     * al confirmar el pedido de verdad (Checkout::procesarPedido(), donde
     * sellForOrder() ya descontó el saldo real -- el hold temporal deja de
     * tener sentido). Las que no se liberan explícitamente igual expiran
     * solas a los 10 min (scopeActive()/el housekeeping de reserveCart()).
     */
    public function releaseReservation(string $token): void
    {
        StockReservation::where('reservation_token', $token)->delete();
    }

    /**
     * Momento en que vence el hold de una sesión -- null si no tiene ninguna
     * reserva activa (todavía no llegó a Pago, ya expiró, o ya se liberó).
     * Todas las filas de un mismo token comparten el mismo expires_at (se
     * crean juntas en reserveCart()), así que cualquiera sirve; max() por si
     * alguna vez conviven filas de dos activaciones distintas sin liberar.
     */
    public function reservationExpiresAt(string $token): ?Carbon
    {
        $expiresAt = StockReservation::query()
            ->active()
            ->where('reservation_token', $token)
            ->max('expires_at');

        return $expiresAt ? Carbon::parse($expiresAt) : null;
    }

    /**
     * Descuenta el stock de cada item del pedido. Se llama DENTRO de la
     * misma transacción de Checkout::guardarPedido() -- si algún item no
     * tiene stock suficiente, la excepción revierte también la creación del
     * pedido/items (nunca queda un Order persistido sin su stock
     * descontado). Si no hay punto de venta resoluble, no descuenta nada en
     * vez de bloquear el checkout -- es una falta de configuración del
     * admin (ninguna sede marcada), no un problema de stock real.
     */
    public function sellForOrder(Order $order): void
    {
        $pickupPoint = $this->resolveLocationForOrder($order);

        if (! $pickupPoint) {
            return;
        }

        $fallbackPickupPoint = $this->resolveFallbackLocation($order->delivery_type, $pickupPoint);

        foreach ($order->items as $item) {
            $this->sellItemAcrossLocations($item->product, $pickupPoint, $fallbackPickupPoint, $item->variant_name, $item->quantity, $order);
        }
    }

    /**
     * Descuenta UN item, primero de $pickupPoint y -- si no alcanza ahí -- el
     * resto de $fallbackPickupPoint (ver resolveFallbackLocation()). Mismo
     * reparto que reserveCart(): agota primero lo propio de la sucursal,
     * después la sede central. Si tampoco alcanza en la sede central (o no
     * hay fallback -- domicilio, o la sucursal elegida YA ES la sede), el
     * adjust() final es quien lanza InsufficientStockException -- mismo
     * comportamiento de "revierte todo el pedido" (ver guardarPedido()) que
     * ya tenía un único adjust() antes de que "retiro" pudiera repartirse
     * entre dos puntos de venta.
     */
    private function sellItemAcrossLocations(
        Product $product,
        PickupPoint $pickupPoint,
        ?PickupPoint $fallbackPickupPoint,
        ?string $variantName,
        int $quantity,
        Order $order,
    ): void {
        $stockPrimario = (int) (Stock::query()
            ->where('product_id', $product->id)
            ->where('pickup_point_id', $pickupPoint->id)
            ->where('variant_name', $variantName ?? '')
            ->value('quantity') ?? 0);

        $desdePrimario = min($quantity, max(0, $stockPrimario));
        $pendiente = $quantity - $desdePrimario;

        if ($desdePrimario > 0) {
            $this->adjust(
                product: $product,
                pickupPoint: $pickupPoint,
                variantName: $variantName,
                delta: -$desdePrimario,
                type: 'salida_venta',
                order: $order,
            );
        }

        if ($pendiente < 1) {
            return;
        }

        $this->adjust(
            product: $product,
            pickupPoint: $fallbackPickupPoint ?? $pickupPoint,
            variantName: $variantName,
            delta: -$pendiente,
            type: 'salida_venta',
            order: $order,
        );
    }

    /**
     * Reverso de sellForOrder(): repone el stock de cada item exactamente en
     * el/los punto(s) de donde salió -- lee los propios StockMovement
     * ('salida_venta') que sellForOrder() dejó para este pedido, en vez de
     * volver a resolver el punto de venta HOY (lo que hacía antes). Dos
     * motivos: (1) desde que "retiro" puede repartirse entre sucursal + sede
     * central (ver sellItemAcrossLocations()), re-resolver solo devuelve UN
     * punto y repondría todo ahí, dejando la sucursal con menos stock del
     * que en realidad tenía antes de la venta; (2) de paso corrige un caso
     * raro que ya existía antes de esto -- si la sede marcada
     * is_headquarters/is_default cambia entre la venta y la cancelación, ya
     * no repone en el punto equivocado.
     */
    public function restoreForCancelledOrder(Order $order): void
    {
        $movimientos = StockMovement::query()
            ->where('order_id', $order->id)
            ->where('type', 'salida_venta')
            ->get();

        foreach ($movimientos as $movimiento) {
            $product = $movimiento->product;
            $pickupPoint = $movimiento->pickupPoint;

            if (! $product || ! $pickupPoint) {
                continue;
            }

            $this->adjust(
                product: $product,
                pickupPoint: $pickupPoint,
                variantName: $movimiento->variant_name,
                delta: abs($movimiento->quantity_change),
                type: 'cancelacion',
                order: $order,
            );
        }
    }
}
