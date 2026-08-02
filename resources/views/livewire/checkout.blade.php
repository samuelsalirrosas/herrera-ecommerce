<div>
    <style>
        body {
            background-color: #fdfaf4;
        }

        .checkout-card {
            background: #fff;
            border: 1px solid #eee;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
            margin-bottom: 1.5rem;
            transition: border-color 0.3s ease;
        }

        .checkout-card:focus-within {
            border-color: var(--color-primary);
        }

        .step-badge {
            background-color: #2b170f;
            color: #fff;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-weight: 600;
            margin-right: 10px;
        }

        /* Mismo tratamiento que .delivery-option (Entrega): borde transparente por
           defecto, neutro en hover, y borde completo en color de marca solo cuando
           está seleccionada -- para que Entrega y Pago se vean consistentes. */
        .payment-option {
            border: 2px solid transparent;
            border-radius: 8px;
            padding: 15px;
            cursor: pointer;
            background-color: #f8f9fa;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        /* Stormy Teal (no Golden Bronze) para hover y seleccionado -- Golden Bronze
           queda reservado para botones de acción, no para indicar selección. Mismo
           color que usa el radio en :checked más abajo, para no mezclar dos acentos
           distintos en el mismo elemento. */
        .payment-option:hover {
            border-color: var(--color-primary);
        }

        /* La opción seleccionada lleva un tinte suave de Stormy Teal (mismo criterio
           que .pickup-point-card más abajo) en vez del gris claro de las demás, para
           que se lea como la tarjeta "activa" en vez de blanco liso. */
        .payment-option:has(.payment-input:checked) {
            border-color: var(--color-primary);
            background-color: rgba(var(--color-primary-rgb), 0.08);
        }

        /* Verde de marca en vez del azul nativo de Bootstrap para TODOS los radios de
           este componente (Pago y Opciones de entrega comparten .form-check-input).
           accent-color no alcanza porque Bootstrap dibuja su propio ícono vía
           background-color/background-image en :checked/:focus; hay que pisar esas
           props. Si :checked y :focus coinciden (radio marcado y enfocado), Bootstrap
           además pinta el puntito interior de azul claro -- se pisa aparte abajo. */
        .form-check-input:checked {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
        }

        .form-check-input:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 0.25rem rgba(var(--color-primary-rgb), 0.25);
        }

        .form-check-input:checked:focus {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='-4 -4 8 8'%3e%3ccircle r='3' fill='%23fff'/%3e%3c/svg%3e");
        }

        /* Bloque de QR (Yape/Plin): caja cuadrada fija para que el layout de 2
           columnas no salte según el tamaño real de cada imagen, y contenedor
           position:relative para anclar el botón de lupa encima del QR. */
        .qr-wrap {
            position: relative;
            width: 140px;
            height: 140px;
            flex-shrink: 0;
        }

        .qr-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            background-color: #fff;
            border-radius: 10px;
            cursor: zoom-in;
        }

        /* Ícono de trazo delgado (ver x-icon-expand) sobre fondo blanco sólido --
           necesario para que se lea sobre el QR debajo, a diferencia de
           .cart-drawer-remove-btn (transparente) que no tiene ese problema. Gris
           de fondo al hover en vez del tinte de marca. */
        .qr-zoom-btn {
            position: absolute;
            bottom: 6px;
            right: 6px;
            width: 28px;
            height: 28px;
            flex-shrink: 0;
            border: none;
            background-color: #fff;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            color: var(--color-primary);
            cursor: pointer;
            transition: background-color .15s ease;
        }

        .qr-zoom-btn:hover {
            background-color: #e9ecef;
        }

        /* Fila de acciones (copiar/compartir/ampliar) bajo el titular/teléfono de
           Yape/Plin: outline sutil + tinte de marca en hover, mismo criterio que el
           resto de botones circulares secundarios del checkout. A diferencia de
           .qr-zoom-btn, acá no hace falta fondo blanco "de rescate" porque no viven
           encima de una imagen. */
        .payment-action-btn {
            width: 32px;
            height: 32px;
            flex-shrink: 0;
            border: 1px solid var(--color-border-subtle);
            background-color: #fff;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--color-primary);
            font-size: 0.85rem;
            cursor: pointer;
            transition: background-color .15s ease, border-color .15s ease;
        }

        .payment-action-btn:hover {
            background-color: rgba(var(--color-primary-rgb), 0.08);
            border-color: var(--color-primary);
        }

        .custom-input {
            border-radius: 10px;
            border: 1px solid #ddd;
            padding: 12px 15px;
        }

        select.custom-input {
            padding-right: 2.25rem;
        }

        /* Dropzone de la captura de pago (reemplaza el input nativo con botón):
           recuadro alto, borde punteado sutil, ícono + texto de invitación
           centrados. El <input type="file"> real vive encima, estirado a todo el
           recuadro y con opacity:0 (nunca display:none, para no perder ni el click
           nativo ni el drop nativo de archivo) -- el ícono/texto son decorativos y
           quedan debajo en el stacking normal, así que todo el puntero cae siempre
           sobre el input real. Alpine solo maneja el feedback visual de dragover
           (is-dragging); el drop en sí lo procesa el navegador nativamente sobre el
           input, sin JS custom. */
        .payment-dropzone {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 120px;
            padding: 16px;
            text-align: center;
            border: 2px dashed var(--color-border-subtle);
            border-radius: 12px;
            background-color: var(--color-bg-cream);
            box-sizing: border-box;
            transition: border-color 0.15s ease;
        }

        .payment-dropzone.is-dragging {
            border-color: var(--color-primary);
        }

        .payment-dropzone-input {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
            opacity: 0;
            cursor: pointer;
        }

        .payment-dropzone-icon {
            font-size: 1.5rem;
            color: var(--color-primary);
        }

        .payment-dropzone-text {
            font-size: 0.82rem;
            line-height: 1.4;
            color: #a99a80;
        }

        /* Estado "ya hay archivo": el mismo recuadro se achica a un cuadrado
           compacto y muestra la miniatura -- ya no hay input adentro (hay que
           quitar la captura con la "X" antes de poder elegir otra). */
        .payment-dropzone.has-file {
            display: inline-flex;
            width: 110px;
            height: 110px;
            min-height: 0;
            padding: 0;
            border-style: solid;
        }

        .payment-dropzone-preview {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 9px;
            display: block;
        }

        /* Botón circular "X" superpuesto en la esquina superior derecha de la
           miniatura de la captura cargada, para poder quitarla y elegir otra. */
        .payment-proof-remove-btn {
            position: absolute;
            top: -6px;
            right: -6px;
            width: 18px;
            height: 18px;
            padding: 0;
            border: none;
            border-radius: 50%;
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.55rem;
            line-height: 1;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .payment-proof-remove-btn:hover {
            background-color: var(--color-primary-dark);
        }

        /* Barra de progreso de subida de la captura de pago -- solo se muestra
           mientras dura la subida real del archivo (eventos livewire-upload-*),
           nunca al quitarla con la "X" (eso es un $set, no un upload). */
        .payment-progress-bar {
            margin-top: 8px;
            height: 6px;
            border-radius: 999px;
            background-color: var(--color-border-subtle);
            overflow: hidden;
        }

        .payment-progress-bar-fill {
            height: 100%;
            background-color: var(--color-primary);
            transition: width 0.15s ease;
        }

        .custom-input:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 0.2rem rgba(var(--color-primary-rgb), 0.25);
            outline: none;
        }

        /* Los dígitos del código (Yape/BCP/BBVA) son cajas pequeñas (36x36px) --
           el padding de 12px 15px que trae .custom-input para inputs normales
           desborda el dígito, hay que anularlo acá. */
        .otp-digit {
            padding: 0;
        }

        /* Refuerzo explícito del foco en Stormy Teal (no el azul nativo del navegador)
           para estas cajas -- mismo criterio que el resto de .custom-input, pero
           declarado aparte para que no dependa del orden de cascada con .otp-digit. */
        .otp-digit:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 0.2rem rgba(var(--color-primary-rgb), 0.25);
            outline: none;
        }

        .btn-checkout {
            background-color: var(--color-primary-hover);
            color: var(--color-text-on-accent);
            border: none;
            border-radius: var(--radius-md);
            padding: 15px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-checkout:hover {
            background-color: var(--color-primary-hover-dark);
            transform: translateY(-2px);
            color: var(--color-text-on-accent);
        }

        .btn-checkout:disabled {
            opacity: .6;
            cursor: not-allowed;
            transform: none;
        }

        /* Botones de avance de paso del stepper (Carro -> Entrega -> Pago -> ¡Listo!):
           mismo estilo en todos -- pill, sin ícono, verde del proyecto, 48px de alto,
           sin box-shadow. El estado de carga reutiliza wire:loading.attr="disabled" en
           el botón + spans wire:loading.remove/wire:loading, igual que ya hacían estos botones. */
        .btn-step-advance {
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
            border: none;
            border-radius: var(--radius-full);
            height: 48px;
            padding: 0 15px;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }

        .btn-step-advance:hover {
            background-color: var(--color-primary-dark);
            color: var(--color-text-on-accent);
        }

        .btn-step-advance:disabled {
            opacity: .75;
            cursor: not-allowed;
        }

        /* Mismo spinner circular que .cart-qty-pill-spinner / .product-card-add-spinner
           (public/css/style.css, misma animación @keyframes product-card-add-spin) --
           acá en variante blanca porque va sobre el fondo sólido teal del botón. */
        .btn-step-advance-spinner {
            display: inline-block;
            width: 13px;
            height: 13px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #fff;
            animation: product-card-add-spin 0.7s linear infinite;
        }

        /* Botón "Aplicar" del cupón: acción secundaria, no debe competir con
           "Finalizar pedido" (.btn-checkout, verde sólido). Ghost button con el
           mismo verde de marca, mismas medidas que .form-control (altura 50px,
           radio 10px) para que quede alineado en el flex con el input. */
        .btn-coupon-apply {
            height: 50px;
            padding: 0 20px;
            border-radius: 10px;
            border: 1.5px solid var(--color-primary);
            background-color: transparent;
            color: var(--color-primary);
            font-weight: 600;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .btn-coupon-apply:hover:not(:disabled) {
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
        }

        .btn-coupon-apply:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        /* Mismo spinner que .btn-step-advance-spinner pero en verde, porque acá
           el fondo del botón sigue transparente mientras carga (no sólido). */
        .btn-coupon-apply-spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2.5px solid rgba(var(--color-primary-rgb), 0.35);
            border-top-color: var(--color-primary);
            animation: product-card-add-spin 0.7s linear infinite;
        }

        .coupon-input-wrap {
            position: relative;
        }

        /* text-transform en el input mayuscula lo que se escribe, pero el
           navegador también lo aplica al placeholder por herencia -- por eso
           el placeholder se veía en mayúsculas aunque el texto en el atributo
           ya estaba en minúscula. Se anula solo para el placeholder. */
        .coupon-input {
            text-transform: uppercase;
            padding-right: 2.25rem;
        }

        .coupon-input::placeholder {
            text-transform: none;
        }

        /* Bootstrap agrega su propio ícono de validación (círculo rojo) al
           input cuando tiene .is-invalid -- acá solo queremos el botón "x"
           circular de .coupon-input-clear-btn, sin ese ícono nativo compitiendo
           al lado. Se anula el background-image y se vuelve al padding propio
           del input (Bootstrap también agranda el padding-right para dejarle
           espacio a su ícono). */
        .coupon-input.is-invalid {
            background-image: none;
            padding-right: 2.25rem;
        }

        .coupon-input-icons {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Botón "x" para limpiar el cupón -- solo visible con texto en el
           input (ver x-show="hasText"), discreto para no competir con el
           botón "Aplicar". */
        .coupon-input-clear-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            border: none;
            padding: 0;
            background-color: rgba(0, 0, 0, 0.08);
            color: #666;
            font-size: 11px;
            line-height: 1;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .coupon-input-clear-btn:hover {
            background-color: rgba(0, 0, 0, 0.15);
            color: #333;
        }

        /* Animación para la pantalla de éxito */
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .text-brown {
            color: #2b170f;
        }

        .text-gold {
            color: var(--color-primary);
        }

        .bg-gold {
            background-color: var(--color-primary);
        }

        /* Botones concisos */
        .btn-primary-gold {
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-primary-gold:hover {
            background-color: var(--color-primary-hover);
            color: var(--color-primary);
        }

        /* Botones de la pantalla de éxito ("Seguir Comprando" / "Enviar Comprobante"):
           mismo pill (altura 48px, radio completo) y mismos estilos primario/secundario
           que "Ir al carrito" (.cart-drawer-checkout-btn) y "Seguir comprando"
           (.cart-drawer-btn-text) del drawer -- no se reutiliza .btn-primary-gold acá
           porque esa clase también la usa el botón "Guardar dirección" (8px de radio,
           no pill) y no debe cambiar de forma. */
        .btn-success-primary {
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
            border: none;
            border-radius: var(--radius-full);
            height: 48px;
            padding: 0 32px;
            font-weight: 600;
            transition: background-color 0.3s ease;
        }

        .btn-success-primary:hover {
            background-color: var(--color-primary-dark);
            color: var(--color-text-on-accent);
        }

        .btn-success-secondary {
            background-color: transparent;
            color: var(--color-primary);
            border: none;
            border-radius: var(--radius-full);
            height: 48px;
            padding: 0 32px;
            font-weight: 600;
            transition: background-color 0.2s ease;
        }

        .btn-success-secondary:hover {
            background-color: rgba(var(--color-primary-rgb), 0.08);
            color: var(--color-primary);
        }

        /* Tracker de estado del pedido (pantalla de éxito): refleja $orderStatus real
           (ver comentario en el bloque HTML más abajo, junto al bloque PHP que arma
           $trackerStep, para el detalle de por qué en la práctica casi siempre se ve
           "En revisión" activo). Vive dentro de un .checkout-card (mismo recuadro/borde que el
           resto del proyecto) con p-4 py-5 en el HTML para el padding extra. Cada
           paso es una columna (nodo arriba, texto abajo) a diferencia de
           .checkout-timeline (fila, texto al lado), así que la línea conectora no
           puede centrarse con align-self respecto a toda la columna (el texto de
           abajo correría su punto medio) -- se ancla con un margin-top igual al
           radio del nodo (mitad de 40px) para alinearse con su centro sin importar
           el alto del texto. */
        .order-tracker {
            display: flex;
            align-items: flex-start;
            justify-content: center;
        }

        .order-tracker-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.6rem;
            flex: 0 0 auto;
        }

        /* Nodo inactivo: blanco con anillo delgado (no relleno sólido) -- más liviano
           y "amigable" que un círculo tan opaco; el activo sí se rellena para que
           destaque como único paso resaltado. */
        .order-tracker-node {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            background-color: #fff;
            border: 2px solid #ece4d6;
            color: #c2b7a3;
            transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease;
        }

        .order-tracker-step.is-active .order-tracker-node {
            position: relative;
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-text-on-accent);
            box-shadow: 0 0 0 4px rgba(var(--color-primary-rgb), 0.12);
        }

        /* Anillo de pulso del nodo activo: sutil y lento (3.2s) para transmitir
           "en vivo" sin urgencia. Pseudo-elemento aparte para no pelear con el
           box-shadow estático del nodo. */
        .order-tracker-step.is-active .order-tracker-node::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 2px solid var(--color-primary);
            animation: order-tracker-pulse 3.2s ease-out infinite;
        }

        @keyframes order-tracker-pulse {
            0% {
                transform: scale(1);
                opacity: 0.5;
            }
            100% {
                transform: scale(1.6);
                opacity: 0;
            }
        }

        /* Paso ya superado (status real por delante de este nodo): relleno sólido
           igual que el activo, pero sin el anillo de pulso (eso queda reservado
           para el paso EN CURSO) y con el ícono cambiado a un check en el Blade. */
        .order-tracker-step.is-done .order-tracker-node {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            color: var(--color-text-on-accent);
        }

        .order-tracker-label {
            font-weight: 600;
            font-size: 0.82rem;
            color: #c2b7a3;
            text-align: center;
            white-space: nowrap;
        }

        .order-tracker-step.is-active .order-tracker-label,
        .order-tracker-step.is-done .order-tracker-label {
            color: #2b170f;
        }

        .order-tracker-line {
            flex: 0 1 28px;
            height: 2px;
            background-color: #ece4d6;
            margin: 20px 2px 0;
            min-width: 12px;
        }

        .order-tracker-line.is-done {
            background-color: var(--color-primary);
        }

        @media (max-width: 575px) {
            .order-tracker-label {
                font-size: 0.7rem;
            }

            .order-tracker-line {
                flex-basis: 16px;
                margin: 20px 1px 0;
                min-width: 8px;
            }
        }

        /* Acción secundaria "cambiar selección" (dirección / punto de retiro / fecha):
           es un link de texto, no un botón -- mismo estilo en los tres casos. La
           flecha indica si las opciones de abajo están desplegadas (rotada 180°)
           o contraídas, y gira con la misma transición al hacer toggle. */
        .btn-change-selection {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: none;
            border: none;
            color: var(--color-primary);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 0;
            transition: color 0.2s ease;
        }

        .btn-change-selection:hover {
            color: var(--color-primary-dark);
        }

        .btn-change-selection-text {
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .btn-change-selection-icon {
            font-size: 0.7em;
            transition: transform 0.2s ease;
        }

        .btn-change-selection-icon.is-open {
            transform: rotate(180deg);
        }

        /* Nombre del producto en el acordeón "Productos (X)": máximo 2 líneas con
           ellipsis, sin reservar el alto de una 2da línea cuando el nombre entra
           en 1 sola -- a diferencia de .product-card-name (usado en /tienda), que
           sí reserva ese espacio vía altura fija inline en product-info-block. */
        .checkout-product-name {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.3;
        }

        /* Columna de nombre del producto (acordeón "Productos (X)"): ancho derivado
           del espacio restante de la fila (imagen fija + precio fijo), no del largo
           del propio texto -- mismo criterio que .cart-item-info en /carrito
           (flex-basis 0 + min-width 0), así el ancho es igual en todas las filas sin
           importar si esa fila en particular tiene precio tachado o no. */
        .checkout-product-name-col {
            flex: 1 1 0;
            min-width: 0;
        }

        /* Columna de precio (misma fila): ancho fijo -- suficiente para el caso más
           ancho (tachado + precio con descuento) -- para que NUNCA sea ella la que
           varíe el espacio disponible para el nombre de una fila a otra. Sin tachado,
           el precio simplemente queda alineado a la derecha dentro de ese mismo ancho. */
        .checkout-product-price {
            flex: 0 0 auto;
            min-width: 140px;
            justify-content: flex-end;
        }

        .summary-item-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        /* Sub-bloques dentro del recuadro combinado "Tus productos" + "Opciones
           de entrega": ya no tienen su propio borde/caja -- el único borde de
           caja visible en la sección es el de .checkout-card exterior. Se
           diferencian entre sí con espaciado (mb-4 en el markup) y una línea
           divisoria sutil cuando van uno detrás de otro. */
        .checkout-subblock+.checkout-subblock {
            padding-top: 1.25rem;
        }

        /* Tarjetas de "Opciones de entrega": borde completo (los 4 lados) en color
           de marca cuando está seleccionada (ver :style inline con $wire.deliveryOption
           en el label), y borde neutro sutil en hover. El borde transparente por
           defecto reserva el mismo espacio para que no salte el layout. */
        .delivery-option {
            border: 2px solid transparent;
            border-radius: 8px;
            padding: 15px;
            cursor: pointer;
            transition: border-color 0.2s ease;
        }

        .delivery-option:hover {
            border-color: var(--color-primary-hover);
        }

        /* Tarjetas individuales de la grilla "Elegir otro punto de retiro":
           a diferencia de .delivery-option (sin borde propio), estas sí llevan
           borde visible y un tinte suave de Stormy Teal para distinguirlas como
           opciones dentro de la grilla. */
        .delivery-option.pickup-point-card {
            border: 1px solid var(--color-border-subtle, #e5ded4);
            background-color: rgba(var(--color-primary-rgb), 0.08);
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        /* Misma especificidad que .delivery-option:hover (dos selectores) -- sin este
           :hover propio, el border/background estáticos de arriba ganan por ser la
           regla declarada después, y el hover heredado nunca se ve. */
        .delivery-option.pickup-point-card:hover {
            border-color: var(--color-primary);
            background-color: rgba(var(--color-primary-rgb), 0.16);
        }

        /* El contenedor de la pantalla de éxito tiene un max-width:800px propio (más
           angosto que el .container normal de Bootstrap a partir de lg), así que el
           % de .col-lg-5 ahí adentro NO da el mismo ancho en px que en Entrega/Pago.
           Se fuerza el ancho exacto (col-lg-5 de un .container sin recortar, con
           gutter g-5) en cada breakpoint para que el recuadro de resumen mida lo mismo
           en los 4 steps del checkout, sin tocar el resto de la pantalla de éxito. */
        @media (min-width: 992px) {
            .checkout-summary-match-width {
                flex: 0 0 auto;
                width: 390px;
            }
        }

        @media (min-width: 1200px) {
            .checkout-summary-match-width {
                width: 465px;
            }
        }

        @media (min-width: 1400px) {
            .checkout-summary-match-width {
                width: 540px;
            }
        }

        .btn-remove-item {
            color: #dc3545;
            background: #fff0f0;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .btn-remove-item:hover {
            background: #dc3545;
            color: #fff;
        }

        /* 1. Contenedor de la opción legal (checkbox + texto) */
        .legal-option-container {
            display: flex;
            /* Alineación horizontal de checkbox y texto */
            align-items: flex-start;
            /* Alinea el checkbox al inicio de la primera línea de texto */
            gap: 12px;
            /* Espaciado fijo entre checkbox y texto */
            padding: 8px 16px;
            /* Padding interno para que respire */
            margin-bottom: 8px;
            /* Separación entre checkboxes */
            background-color: transparent;
            /* O puedes usar var(--color-bg-white) si quieres un fondo */
            border-radius: 8px;
            /* Un radio suave para que no sea un cuadrado rígido */
            transition: background-color 0.2s ease;
        }

        .legal-option-container:hover {
            background-color: rgba(43, 23, 15, 0.03);
            /* Un hover suave con tu color oscuro */
        }

        /* 2. El checkbox personalizado */
        .custom-legal-checkbox {
            flex-shrink: 0;
            /* IMPRESCINDIBLE: El checkbox no se aplasta, mantiene su tamaño */
            width: 20px;
            /* Tamaño del checkbox */
            height: 20px;
            margin-top: 2px;
            /* Pequeño ajuste para centrarlo visualmente con la primera línea de texto */
            cursor: pointer;
            border-radius: 4px;
            /* Un borde un poco más suave */
            border: 1px solid #ddd;
            /* Color neutro de borde */
            accent-color: var(--color-primary);
        }

        /* 3. El texto del label */
        .legal-label-text {
            flex-grow: 1;
            /* IMPRESCINDIBLE: El texto toma todo el espacio restante */
            color: var(--color-text-main);
            /* Tu color oscuro de texto */
            font-size: 0.9rem;
            /* Tamaño de fuente reducido y legible */
            line-height: 1.4;
            /* Espaciado entre líneas para mejor lectura de textos largos */
            word-wrap: break-word;
            /* Forza a romper palabras si son ridículamente largas (para no romper el layout) */
            cursor: pointer;
        }

        /* Opcional: Estilo para los enlaces dentro del texto legal */
        .legal-label-text a {
            color: var(--color-primary);
            font-weight: 500;
            text-decoration: underline;
            text-underline-offset: 3px;
        }
    </style>

    @if($isSuccess)
    <div class="container pb-5 fade-in-up" style="max-width: 800px;">

        <div class="text-center mb-5">
            <h1 class="fw-bold text-brown mb-2 fs-3">¡Pedido Recibido!</h1>
            <span class="badge rounded-pill mb-2 px-3 py-2" style="background-color: #fff3cd; color: #8a6d3b; font-weight: 600;">En revisión</span>
            <p class="text-muted mb-0">Hemos recibido tu pedido <strong>{{ $orderNumber }}</strong> y tu comprobante de pago. Nuestro equipo está validando la información para empezar a preparar tu envío. ¿Tienes prisa? Avísanos por WhatsApp para validarlo al instante.</p>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
            <a href="{{ $whatsappUrl }}" target="_blank" class="btn btn-success-primary d-flex justify-content-center align-items-center text-decoration-none text-center">
                Enviar por WhatsApp
            </a>
            <a href="{{ route('tienda') }}" class="btn btn-success-secondary d-flex justify-content-center align-items-center text-decoration-none text-center">
                Seguir Comprando
            </a>
        </div>

        {{-- Tracker de estado del pedido: refleja $orderStatus (seteado en
             Checkout::procesarPedido() justo después de crear el Order), mismos 4
             valores/labels que el Select "Estado" de OrderResource en Filament
             (pending/processing/shipped/completed -- 'cancelled' u otro valor no
             contemplado no resalta ningún paso). OJO: esta pantalla de éxito solo se
             ve una vez, justo después de pagar -- $orderStatus llega siempre en
             'pending' en el uso real, porque no hay forma de que el admin cambie el
             status en Filament ANTES de que el cliente vea esta pantalla. Si más
             adelante existe una página de "seguimiento de pedido" revisitable por
             URL, ahí sí se vería el tracker avanzar con el status real. mt-3 lo
             separa del botón de arriba; mismo ancho que "Tus productos" (misma
             col-lg-5 mx-auto checkout-summary-match-width, ver comentario más abajo
             sobre esa clase). --}}
        @php
            $trackerStep = match($orderStatus) {
                'pending' => 1,
                'processing' => 2,
                'shipped' => 3,
                'completed' => 4,
                default => 0, // 'cancelled' u otro valor no contemplado
            };
            $trackerSteps = [
                1 => ['label' => 'En revisión', 'icon' => 'fa-clipboard-check'],
                2 => ['label' => 'En preparación', 'icon' => 'fa-box-open'],
                3 => ['label' => 'En camino', 'icon' => 'fa-truck'],
                4 => ['label' => 'Entregado', 'icon' => 'fa-check-circle'],
            ];
        @endphp
        <div class="row g-5 mt-3 mb-4">
            <div class="col-lg-5 mx-auto checkout-summary-match-width">
                <div class="checkout-card p-4 py-4 mb-0">
                    <div class="order-tracker">
                        @foreach($trackerSteps as $n => $meta)
                        <div class="order-tracker-step {{ $trackerStep > $n ? 'is-done' : ($trackerStep === $n ? 'is-active' : '') }}">
                            <div class="order-tracker-node">
                                <i class="fas {{ $trackerStep > $n ? 'fa-check' : $meta['icon'] }}"></i>
                            </div>
                            <span class="order-tracker-label">{{ $meta['label'] }}</span>
                        </div>
                        @if($n < 4)
                        <div class="order-tracker-line {{ $trackerStep > $n ? 'is-done' : '' }}"></div>
                        @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-5 mb-4">
            <div class="col-lg-5 mx-auto checkout-summary-match-width">
                <p class="d-flex align-items-center gap-2 mb-3">
                    <i class="fas fa-truck text-gold" aria-hidden="true"></i>
                    <span class="text-muted">{{ $savedDireccionLabel }}: <strong class="text-brown">{{ $savedDireccionValor }}</strong></span>
                </p>
                <p class="d-flex align-items-center gap-2 mb-3">
                    <i class="fas fa-receipt text-gold" aria-hidden="true"></i>
                    <span class="text-muted">Pagaste en total: <strong class="text-brown">S/ {{ number_format($savedTotal, 2) }}</strong></span>
                </p>
                <p class="text-muted mb-0">
                    Sigue su estado y fecha de entrega estimada en la sección
                    <a href="{{ route('orders.index') }}" class="fw-semibold">Mis Pedidos</a>.
                </p>
            </div>
        </div>

        {{-- Recuadro de resumen de compra: se envuelve en la misma grilla col-lg-5 que
             usan Entrega/Pago (row.g-5 > col-lg-5) para que el ancho resultante sea
             idéntico en los 4 steps del checkout -- aquí sin columna hermana, centrado
             con mx-auto, ya que esta pantalla es de una sola columna. Mismo título
             "Resumen de compra" fuera del recuadro que en Entrega/Pago. --}}
        <div class="row g-5 mb-4">
            <div class="col-lg-5 mx-auto checkout-summary-match-width">
                <h5 class="fw-semibold mb-0" style="color: #2b170f;">Tus productos</h5>
            </div>
        </div>

        <div class="row g-5">
            <div class="col-lg-5 mx-auto checkout-summary-match-width">
                <div class="p-4">
                    @foreach($savedCartItems as $item)
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <img src="{{ asset($item['image']) }}" alt="{{ $item['name'] }}" class="summary-item-img border">
                            <div>
                                <span class="cart-drawer-item-name">{{ $item['name'] }}</span>
                                <small class="text-muted d-block" style="font-size: var(--text-sm);">
                                    @if($item['variant'])
                                    {{ $item['variant'] }} &middot; Cant: {{ $item['qty'] }} Und.
                                    @else
                                    Cant: {{ $item['qty'] }} Und.
                                    @endif
                                </small>
                            </div>
                        </div>
                        <span class="fw-semibold text-brown text-nowrap">S/ {{ number_format($item['price'] * $item['qty'], 2) }}</span>
                    </div>
                    @endforeach

                    <div class="d-flex justify-content-between mb-2 mt-4">
                        <span class="text-muted">Subtotal</span>
                        <span class="text-brown text-nowrap">S/ {{ number_format($savedTotal, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between {{ $savedPromocionEnvio > 0 ? 'mb-2' : 'mb-3 pb-3 border-bottom' }}">
                        <span class="text-muted">Envío</span>
                        <span class="text-brown text-nowrap">S/ {{ number_format($savedCostoEnvio, 2) }}</span>
                    </div>
                    @if($savedPromocionEnvio > 0)
                    <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                        <span class="text-success">Promoción de envío GRATUITO</span>
                        <span class="fw-semibold text-success text-nowrap">-S/ {{ number_format($savedPromocionEnvio, 2) }}</span>
                    </div>
                    @endif
                    @if($savedCouponDiscount > 0)
                    <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                        <span class="text-success">Cupón "{{ $savedCouponCode }}"</span>
                        <span class="fw-semibold text-success text-nowrap">-S/ {{ number_format($savedCouponDiscount, 2) }}</span>
                    </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold text-brown">Total</span>
                        <span class="fw-bold text-gold text-nowrap">S/ {{ number_format($savedTotal, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

    @else
    <div class="container py-3">
        <div class="row g-5">
            <div class="col-lg-7">
                @if($stage === 'pago')
                <h3 class="fw-bold mb-4" style="color: #2b170f;">Método de Pago</h3>
                @else
                <h3 class="fw-bold mb-4" style="color: #2b170f;">Información de entrega</h3>
                @endif

                @if($stage === 'entrega')
                <div wire:key="checkout-col7-entrega">
                    <div class="checkout-card p-4">
                        @if(!$addressConfirmed)
                        <h5 class="fw-semibold mb-4 d-flex align-items-center" style="color: #2b170f;">
                            Agregar nueva dirección
                        </h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <select wire:model.live="formDepartamentoId" class="form-select custom-input">
                                    <option value="">Departamento</option>
                                    @foreach(\App\Support\Ubigeo::departamentos() as $dep)
                                    <option value="{{ $dep['id'] }}">{{ $dep['nombre'] }}</option>
                                    @endforeach
                                </select>
                                @error('formDepartamentoId') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <select wire:model.live="formProvinciaId" class="form-select custom-input" @if(empty($provinciasDisponibles)) disabled @endif>
                                    <option value="">Provincia</option>
                                    @foreach($provinciasDisponibles as $prov)
                                    <option value="{{ $prov['id'] }}">{{ $prov['nombre'] }}</option>
                                    @endforeach
                                </select>
                                @error('formProvinciaId') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <select wire:model.live="formDistritoId" class="form-select custom-input" @if(empty($distritosDisponibles)) disabled @endif>
                                    <option value="">Distrito</option>
                                    @foreach($distritosDisponibles as $dist)
                                    <option value="{{ $dist['id'] }}">{{ $dist['nombre'] }}</option>
                                    @endforeach
                                </select>
                                @error('formDistritoId') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <input type="tel" wire:model="formCelular" class="form-control custom-input" placeholder="Celular" maxlength="9">
                                @error('formCelular') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-8">
                                <input type="text" wire:model="formCalle" class="form-control custom-input" placeholder="Calle">
                                @error('formCalle') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-4">
                                <input type="text" wire:model="formNumero" class="form-control custom-input" placeholder="Número">
                                @error('formNumero') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <input type="text" wire:model="formInterior" class="form-control custom-input" placeholder="Dpto / Casa / Oficina (opcional)">
                            </div>
                            <div class="col-md-6">
                                <input type="text" wire:model="formLabel" class="form-control custom-input" placeholder='Nombre para esta dirección (ej. "Casa")'>
                                @error('formLabel') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            @auth
                            <div class="col-12">
                                <div class="legal-option-container">
                                    <input type="checkbox" id="formFavorita" class="custom-legal-checkbox" wire:model="formFavorita">
                                    <label for="formFavorita" class="legal-label-text m-0">Guardar como dirección favorita</label>
                                </div>
                            </div>
                            @endauth
                            <div class="col-12">
                                <button type="button" wire:click="guardarNuevaDireccion" class="btn-primary-gold">
                                    <span wire:loading.remove wire:target="guardarNuevaDireccion">Guardar nueva dirección</span>
                                    <span wire:loading wire:target="guardarNuevaDireccion"><i class="fas fa-spinner fa-spin"></i> Guardando</span>
                                </button>
                                @error('addressConfirmed') <span class="text-danger small d-block mt-2">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        @else
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                            <p class="text-muted mb-0">{{ $this->direccionActivaResumen() }}</p>
                            @if($hasSavedAddresses)
                            <button type="button" wire:click="toggleAddressSwitcher" class="btn-change-selection">
                                <span class="btn-change-selection-text">Elegir otra dirección</span>
                                <i class="fas fa-chevron-down btn-change-selection-icon {{ $showAddressSwitcher ? 'is-open' : '' }}"></i>
                            </button>
                            @endif
                        </div>

                        @if($showAddressSwitcher)
                        <div class="mt-3">
                            <select wire:model.live="selectedAddressId" class="form-select custom-input">
                                @foreach($userAddresses as $addr)
                                <option value="{{ $addr->id }}">{{ $addr->label }} — {{ $addr->textoResumen() }}</option>
                                @endforeach
                                <option value="__new__">+ Agregar nueva dirección</option>
                            </select>
                        </div>
                        @endif
                        @endif
                    </div>

                    @if($addressConfirmed)
                    <div class="checkout-card p-4">
                        <div class="checkout-subblock">
                            <h6 class="fw-semibold mb-4" style="color: #2b170f;">Opciones de entrega</h6>
                            <div class="d-flex flex-column gap-3">
                                @php $puntoSugerido = \App\Models\PickupPoint::find($selectedPickupPointKey); @endphp
                                @if($puntoSugerido)
                                <label class="delivery-option d-flex justify-content-between align-items-start m-0"
                                    :style="$wire.deliveryOption == 'retiro' ? 'border-color: var(--color-primary-hover);' : ''">
                                    <div class="d-flex align-items-start gap-3">
                                        <input type="radio" wire:model.live="deliveryOption" value="retiro" class="form-check-input mt-1 flex-shrink-0">
                                        <div>
                                            <span class="d-block fw-semibold text-dark">{{ $puntoSugerido->name }}</span>
                                            <small class="text-muted d-block">{{ $puntoSugerido->address }}</small>
                                            <small class="text-muted d-block">{{ $puntoSugerido->schedule_text }}</small>
                                            <small class="text-muted d-block mb-1">Disponible desde el {{ \Carbon\Carbon::parse($pickupDate)->locale('es')->translatedFormat('d \d\e F') }}</small>
                                            <button type="button" wire:click="$toggle('showPickupPointPicker')" class="btn-change-selection">
                                                <span class="btn-change-selection-text">Elegir otro punto de retiro</span>
                                                <i class="fas fa-chevron-down btn-change-selection-icon {{ $showPickupPointPicker ? 'is-open' : '' }}"></i>
                                            </button>
                                            @if($showPickupPointPicker)
                                            <div class="row g-2 mt-1" onclick="event.stopPropagation()">
                                                @foreach(\App\Models\PickupPoint::where('active', true)->get() as $point)
                                                <div class="col-md-6">
                                                    <label class="delivery-option pickup-point-card d-block m-0 h-100"
                                                        :style="$wire.selectedPickupPointKey == {{ $point->id }} ? 'border-color: var(--color-primary); background-color: #fffdf9;' : ''">
                                                        <input type="radio" wire:model.live="selectedPickupPointKey" value="{{ $point->id }}" class="form-check-input mt-0 me-2 flex-shrink-0">
                                                        <span class="d-block fw-semibold text-dark">{{ $point->name }}</span>
                                                        <small class="text-muted d-block">{{ $point->address }}</small>
                                                        <small class="text-muted d-block">{{ $point->schedule_text }}</small>
                                                    </label>
                                                </div>
                                                @endforeach
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="fw-semibold text-nowrap text-success">Gratis</span>
                                </label>
                                @endif

                                @if($shippingZone)
                                <label class="delivery-option d-flex justify-content-between align-items-start m-0"
                                    :style="$wire.deliveryOption == 'domicilio' ? 'border-color: var(--color-primary-hover);' : ''">
                                    <div class="d-flex align-items-start gap-3">
                                        <input type="radio" wire:model.live="deliveryOption" value="domicilio" class="form-check-input mt-1 flex-shrink-0">
                                        <div>
                                            <span class="d-block fw-semibold text-dark">Despacho Programado</span>
                                            <small class="text-muted d-block">{{ $shippingZone->eta_text }}</small>
                                            <small class="text-muted d-block mb-1">Entrega estimada el {{ \Carbon\Carbon::parse($deliveryDate)->locale('es')->translatedFormat('d \d\e F') }}, {{ $this->horarioLabel($deliveryTimeSlot) }}</small>
                                            <button type="button" wire:click="$toggle('showDeliveryDatePicker')" class="btn-change-selection">
                                                <span class="btn-change-selection-text">Cambiar fecha u horario</span>
                                                <i class="fas fa-chevron-down btn-change-selection-icon {{ $showDeliveryDatePicker ? 'is-open' : '' }}"></i>
                                            </button>
                                            @if($showDeliveryDatePicker)
                                            <div class="d-flex flex-wrap gap-2 mt-2" onclick="event.stopPropagation()">
                                                <select wire:model.live="deliveryDate" class="form-select custom-input w-auto">
                                                    @foreach($this->proximasFechasHabiles() as $fecha)
                                                    <option value="{{ $fecha }}">{{ \Carbon\Carbon::parse($fecha)->locale('es')->translatedFormat('d \d\e F') }}</option>
                                                    @endforeach
                                                </select>
                                                <select wire:model.live="deliveryTimeSlot" class="form-select custom-input w-auto">
                                                    @foreach($this->horariosDisponibles() as $horario)
                                                    <option value="{{ $horario['value'] }}">{{ $horario['label'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="fw-semibold text-nowrap" style="color: var(--color-primary);">S/ {{ number_format($this->costoEnvioDomicilio(), 2) }}</span>
                                </label>
                                @else
                                <div class="alert alert-warning mb-0" role="alert">
                                    No hay cobertura de despacho a domicilio para esta dirección. Puedes elegir un punto de retiro.
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                @if($stage === 'pago')
                <div wire:key="checkout-col7-pago">
                    <div class="checkout-card p-4">
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="d-flex flex-column gap-3">
                                    <label for="payYape" class="payment-option d-flex align-items-center justify-content-between gap-3 m-0"
                                        x-on:click="$store.checkoutUI.pendingMetodoPago = 'yape'">
                                        <span class="d-flex align-items-center gap-3">
                                            <img src="{{ asset('images/yape-logo.png') }}" alt="Logo Yape" height="30">
                                            <span class="fw-semibold">Yape</span>
                                        </span>
                                        <input type="radio" wire:model.live="metodoPago" id="payYape" value="yape" class="form-check-input flex-shrink-0 payment-input m-0">
                                    </label>
                                    <label for="payPlin" class="payment-option d-flex align-items-center justify-content-between gap-3 m-0"
                                        x-on:click="$store.checkoutUI.pendingMetodoPago = 'plin'">
                                        <span class="d-flex align-items-center gap-3">
                                            <img src="{{ asset('images/plin-logo.png') }}" alt="Logo Plin" height="30">
                                            <span class="fw-semibold">Plin</span>
                                        </span>
                                        <input type="radio" wire:model.live="metodoPago" id="payPlin" value="plin" class="form-check-input flex-shrink-0 payment-input m-0">
                                    </label>
                                    <label for="bcpBank" class="payment-option d-flex align-items-center justify-content-between gap-3 m-0"
                                        x-on:click="$store.checkoutUI.pendingMetodoPago = 'bcp'">
                                        <span class="d-flex align-items-center gap-3">
                                            <img src="{{ asset('images/bcp-logo.png') }}" alt="Logo BCP" height="30">
                                            <span class="fw-semibold">BCP</span>
                                        </span>
                                        <input type="radio" wire:model.live="metodoPago" id="bcpBank" value="bcp" class="form-check-input flex-shrink-0 payment-input m-0">
                                    </label>
                                    <label for="bbvaBank" class="payment-option d-flex align-items-center justify-content-between gap-3 m-0"
                                        x-on:click="$store.checkoutUI.pendingMetodoPago = 'bbva'">
                                        <span class="d-flex align-items-center gap-3">
                                            <img src="{{ asset('images/bbva-logo.png') }}" alt="Logo BBVA" height="30">
                                            <span class="fw-semibold">BBVA</span>
                                        </span>
                                        <input type="radio" wire:model.live="metodoPago" id="bbvaBank" value="bbva" class="form-check-input flex-shrink-0 payment-input m-0">
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-8">
                                {{-- Skeleton: se muestra solo mientras la petición que cambia el método
                                 de pago está en curso (wire:target scoped a metodoPago, no a
                                 cualquier acción del componente -- ver criterio en tienda.blade.php
                                 para el caso sin target). Misma forma aprox. para los 4 métodos:
                                 alcanza para que no haya parpadeo en blanco ni salto brusco al
                                 alternar entre ellos. La sección de "Confirma tu operación" de más
                                 abajo queda fuera de este wire:loading a propósito -- solo el
                                 bloque de QR/info del titular necesita el skeleton.

                                 OJO: nada acá abajo lleva wire:key dinámico. Se probó con un
                                 wire:key="info-pago-{metodoPago}" en el @if/@endif de abajo (para forzar
                                 remount entre métodos) y Livewire truena con "Cannot read properties of
                                 null (reading 'before')" -- el elemento cuyo key cambia se destruye y
                                 recrea en la MISMA pasada donde Livewire también registra los listeners
                                 de wire:loading, y ese cruce revienta el runtime (el bloque entero
                                 desaparece del DOM aunque el HTML que manda el servidor sí lo incluya,
                                 confirmado inspeccionando la respuesta cruda de /livewire/update). El
                                 @if/@elseif normal ya le da a morphdom suficiente diferencia estructural
                                 entre métodos como para no necesitar un key explícito acá.

                                 OJO 2 (bug preexistente, ya resuelto): con el x-data del lightbox
                                 declarado LOCAL en el div .checkout-card de más abajo, cada vez que
                                 stage pasaba de 'entrega' a 'pago' ese x-data se montaba por primera vez
                                 en la MISMA pasada de morph que este wire:loading -- Livewire tiraba el
                                 warning "missing closing tags found" y, un poco después, "Cannot read
                                 properties of null (reading 'before')" al hacer patch, dejando Alpine sin
                                 poder resolver lightboxOpen/qrUrl ("is not defined") y a
                                 window.livewireScriptConfig hecho pedazos (esta vista no tiene
                                 <meta name="csrf-token">, así que Livewire depende 100% de ese objeto
                                 para el CSRF) -- cualquier petición Livewire posterior, sin importar cuál,
                                 terminaba en 419. Reproducía igual con wire:loading quitado del todo, así
                                 que no era este bloque el problema, sino el x-data mounting a mitad de
                                 morph. Arreglado sacando el x-data de acá: lightboxOpen/qrUrl ahora viven
                                 en el store global Alpine.store('qrLightbox', ...) (ver layouts/app.blade.php),
                                 que existe desde el boot de la página y nunca se remonta. --}}
                                <div wire:loading.block wire:target="metodoPago" style="display: none;">
                                    {{-- Yape/Plin: QR cuadrado + 3 líneas de datos del titular. --}}
                                    <div class="rounded-3 p-3" x-show="['yape', 'plin'].includes($store.checkoutUI.pendingMetodoPago)">
                                        <div class="d-flex gap-3 align-items-center">
                                            <div class="skeleton" style="width: 140px; height: 140px; flex-shrink: 0; border-radius: 8px;"></div>
                                            <div class="flex-grow-1">
                                                <div class="skeleton mb-2" style="height: 14px; width: 65%;"></div>
                                                <div class="skeleton mb-2" style="height: 14px; width: 50%;"></div>
                                                <div class="skeleton" style="height: 12px; width: 85%;"></div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- BCP/BBVA: sin QR -- título + 3 líneas de datos bancarios apiladas,
                                         mismo padding (py-3) que el bloque real de más abajo. --}}
                                    <div class="py-3" x-show="['bcp', 'bbva'].includes($store.checkoutUI.pendingMetodoPago)">
                                        <div class="skeleton mb-3" style="height: 14px; width: 55%;"></div>
                                        <div class="skeleton mb-2" style="height: 14px; width: 70%;"></div>
                                        <div class="skeleton mb-2" style="height: 14px; width: 60%;"></div>
                                        <div class="skeleton" style="height: 14px; width: 65%;"></div>
                                    </div>
                                </div>

                                <div wire:loading.remove wire:target="metodoPago">
                                    @if($metodoPago === 'yape')
                                    <div class="rounded-3 p-3">
                                        <div class="d-flex gap-3 align-items-center">
                                            <div class="qr-wrap">
                                                <img src="{{ asset('images/qr-yape.png') }}" alt="QR Yape" class="qr-img rounded shadow-sm"
                                                    @click="$store.qrLightbox.open = true; $store.qrLightbox.url = '{{ asset('images/qr-yape.png') }}'">
                                            </div>
                                            <div class="flex-grow-1 text-center">
                                                <p class="mb-1 small fw-semibold text-dark" style="font-size: 14px;">Noe Aldo Herrera</p>
                                                <p class="mb-2 small fw-semibold text-dark" style="font-size: 14px;">987 654 321</p>
                                                <div class="d-flex justify-content-center gap-2 mb-2" x-data="{ copied: false }">
                                                    <button type="button" class="payment-action-btn" aria-label="Copiar número de teléfono"
                                                        @click="navigator.clipboard.writeText('987654321'); copied = true; setTimeout(() => copied = false, 1500)">
                                                        <i class="fas fa-check" x-show="copied" x-cloak></i>
                                                        <x-icon-copy x-show="!copied" />
                                                    </button>
                                                    <button type="button" class="payment-action-btn" aria-label="Compartir datos de Yape"
                                                        @click="if (navigator.share) { navigator.share({ text: 'Puedes pagarme por Yape al 987 654 321' }) }">
                                                        <x-icon-share />
                                                    </button>
                                                    <button type="button" class="payment-action-btn" aria-label="Ampliar código QR"
                                                        @click="$store.qrLightbox.open = true; $store.qrLightbox.url = '{{ asset('images/qr-yape.png') }}'">
                                                        <x-icon-expand />
                                                    </button>
                                                </div>
                                                <p class="text-muted small mb-0" style="font-size: 12px;">Escanea el código QR desde tu app Yape</p>
                                            </div>
                                        </div>
                                    </div>

                                    @elseif($metodoPago === 'plin')
                                    <div class="rounded-3 p-3">
                                        <div class="d-flex gap-3 align-items-center">
                                            <div class="qr-wrap">
                                                <img src="{{ asset('images/qr-plin.png') }}" alt="QR Plin" class="qr-img rounded shadow-sm"
                                                    @click="$store.qrLightbox.open = true; $store.qrLightbox.url = '{{ asset('images/qr-plin.png') }}'">
                                            </div>
                                            <div class="flex-grow-1 text-center">
                                                <p class="mb-1 small fw-semibold text-dark" style="font-size: 14px;">Noe Aldo Herrera</p>
                                                <p class="mb-2 small fw-semibold text-dark" style="font-size: 14px;">987 654 321</p>
                                                <div class="d-flex justify-content-center gap-2 mb-2" x-data="{ copied: false }">
                                                    <button type="button" class="payment-action-btn" aria-label="Copiar número de teléfono"
                                                        @click="navigator.clipboard.writeText('987654321'); copied = true; setTimeout(() => copied = false, 1500)">
                                                        <i class="fas fa-check" x-show="copied" x-cloak></i>
                                                        <x-icon-copy x-show="!copied" />
                                                    </button>
                                                    <button type="button" class="payment-action-btn" aria-label="Compartir datos de Plin"
                                                        @click="if (navigator.share) { navigator.share({ text: 'Puedes pagarme por Plin al 987 654 321' }) }">
                                                        <x-icon-share />
                                                    </button>
                                                    <button type="button" class="payment-action-btn" aria-label="Ampliar código QR"
                                                        @click="$store.qrLightbox.open = true; $store.qrLightbox.url = '{{ asset('images/qr-plin.png') }}'">
                                                        <x-icon-expand />
                                                    </button>
                                                </div>
                                                <p class="text-muted small mb-0" style="font-size: 12px;">Escanea el código QR desde tu app Plin</p>
                                            </div>
                                        </div>
                                    </div>

                                    @elseif($metodoPago === 'bcp')
                                    <div class="py-3">
                                        <p class="fw-medium text-dark mb-3" style="font-size: 14px;">Transfiere a nuestra cuenta BCP:</p>
                                        <ul class="list-unstyled mb-0 text-muted" style="font-size: 14px;">
                                            <li class="mb-2"><strong>Titular:</strong> Herrera Coffee & Cacao SAC</li>
                                            <li class="mb-2"><strong>Cuenta Soles:</strong> 0011-0123-4567891234</li>
                                            <li><strong>CCI:</strong> 011-123-000456789123-45</li>
                                        </ul>
                                    </div>
                                    @elseif($metodoPago === 'bbva')
                                    <div class="py-3">
                                        <p class="fw-medium text-dark mb-3" style="font-size: 14px;">Transfiere a nuestra cuenta BBVA:</p>
                                        <ul class="list-unstyled mb-0 text-muted" style="font-size: 14px;">
                                            <li class="mb-2"><strong>Titular:</strong> Herrera Coffee & Cacao SAC</li>
                                            <li class="mb-2"><strong>Cuenta Soles:</strong> 0011-0123-1234891234</li>
                                            <li><strong>CCI:</strong> 011-123-000456789123-45</li>
                                        </ul>
                                    </div>
                                    @endif
                                </div>

                                {{-- Verificación del pago: código de dígitos (Yape/BCP/BBVA) y/o captura
                                     de pantalla (Yape/Plin) -- se guardan junto con el pedido y viajan
                                     como texto dentro del mensaje de WhatsApp del Step 4 (ver
                                     Checkout::procesarPedido). --}}
                                <div class="mt-2 pt-4" style="border-top: 1px solid var(--color-border-subtle);">
                                    <h6 class="fw-semibold mb-3" style="color: #2b170f;">Confirma tu operación</h6>

                                    @if($metodoPago === 'yape')
                                    <p class="text-muted small mb-2" style="font-size: 14px;">Para validar tu transferencia y poder enviar tu pedido envíanos el código de seguridad.</p>
                                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                        <p class="fw-medium text-dark mb-0 me-1">Código de Seguridad:</p>
                                        @for ($i = 0; $i < 3; $i++)
                                            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                            wire:model="yapeCode.{{ $i }}"
                                            class="form-control custom-input otp-digit text-center fw-semibold"
                                            style="width: 36px; height: 36px; font-size: 0.9rem;"
                                            x-on:input="$el.value = $el.value.replace(/[^0-9]/g, '').slice(0, 1); if ($el.value.length === 1 && $el.nextElementSibling && $el.nextElementSibling.classList.contains('otp-digit')) { $el.nextElementSibling.focus(); }"
                                            x-on:keydown="if ($event.key === 'Backspace' && $el.value === '' && $el.previousElementSibling && $el.previousElementSibling.classList.contains('otp-digit')) { $el.previousElementSibling.focus(); }">
                                            @endfor
                                    </div>
                                    @error('yapeCode') <span class="text-danger small d-block mb-2">{{ $message }}</span> @enderror

                                    @elseif(in_array($metodoPago, ['bcp', 'bbva']))
                                    <p class="text-muted small mb-2" style="font-size: 14px;">Para validar tu transferencia y poder enviar tu pedido envíanos tu número de operación bancaria.</p>
                                    <p class="fw-medium text-dark mb-2">N° de operación:</p>
                                    <div class="d-flex flex-wrap gap-2 mb-1">
                                        @for ($i = 0; $i < 8; $i++)
                                            <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                            wire:model="operationCode.{{ $i }}"
                                            class="form-control custom-input otp-digit text-center fw-semibold"
                                            style="width: 36px; height: 36px; font-size: 0.9rem;"
                                            x-on:input="$el.value = $el.value.replace(/[^0-9]/g, '').slice(0, 1); if ($el.value.length === 1 && $el.nextElementSibling && $el.nextElementSibling.classList.contains('otp-digit')) { $el.nextElementSibling.focus(); }"
                                            x-on:keydown="if ($event.key === 'Backspace' && $el.value === '' && $el.previousElementSibling && $el.previousElementSibling.classList.contains('otp-digit')) { $el.previousElementSibling.focus(); }">
                                            @endfor
                                    </div>
                                    @error('operationCode') <span class="text-danger small d-block mb-2">{{ $message }}</span> @enderror
                                    @endif

                                    {{-- Por qué esto NO usa livewire-upload-finish para ocultar la barra
                                         (bug reportado dos veces: la barra/alerta de error se quedaban
                                         pegadas encima de la miniatura ya cargada). Root cause confirmado
                                         leyendo vendor/livewire/livewire/dist/livewire.esm.js:
                                         - El "load" del XHR de subida llama a $wire.call('_finishUpload', ...)
                                           -- un request normal de Livewire. Esa respuesta trae AMBAS cosas: el
                                           HTML nuevo (con $paymentProof ya asignado, o sea el <input> de abajo
                                           reemplazado por el <img>) y el dispatch del evento "upload:finished"
                                           (que dispara livewire-upload-finish sobre el <input> original).
                                         - supportMorphDom.js encola el morph con 2 queueMicrotask anidados;
                                           supportDispatches.js encola el dispatch de eventos con 3. Mismo
                                           "effect", pero al vaciarse la cola de microtasks el morph SIEMPRE
                                           corre antes que el dispatch (2 saltos vs 3).
                                         - O sea: para cuando livewire-upload-finish por fin dispara, el morph
                                           YA reemplazó el <input> (el nodo sobre el que Livewire hace
                                           el.dispatchEvent) por el <img> -- ese <input> quedó con
                                           parentNode = null. Un CustomEvent con bubbles:true calcula su
                                           ruta de burbujeo en el momento del dispatch a partir de ese
                                           parentNode; sin padre, no burbujea a NINGÚN ancestro (ni siquiera a
                                           window), así que el x-on:livewire-upload-finish de acá abajo (en
                                           .payment-dropzone, que sí sigue vivo) nunca lo recibe. Pasa SIEMPRE,
                                           no es una carrera ocasional.
                                         - livewire-upload-error/-cancel SÍ son confiables: en esos casos
                                           $paymentProof se queda en null, no hay morph que reemplace el
                                           <input>, así que el burbujeo funciona normal.
                                         Fix: en vez de esperar el evento, el x-effect de abajo observa
                                         $wire.paymentProof directamente (reactividad nativa de Alpine sobre
                                         $wire, no un evento burbujeado) -- apaga "uploading"/"uploadFailed"
                                         en el mismo instante en que el server confirma la subida, sin
                                         depender de un nodo que para entonces ya no existe. --}}
                                    <div class="mt-3" x-data="{ uploading: false, progress: 0, uploadFailed: false }"
                                        x-effect="if ($wire.paymentProof) { uploading = false; uploadFailed = false }">
                                        <label class="small text-muted mb-1 d-block">Adjunta captura de la transferencia</label>

                                        <div class="payment-dropzone {{ $paymentProof ? 'has-file' : '' }}"
                                            x-data="{ dragging: false }"
                                            x-on:dragover.prevent="dragging = true"
                                            x-on:dragenter.prevent="dragging = true"
                                            x-on:dragleave.prevent="dragging = false"
                                            x-on:drop="dragging = false"
                                            x-on:livewire-upload-start="uploading = true; progress = 0; uploadFailed = false"
                                            x-on:livewire-upload-cancel="uploading = false; progress = 0"
                                            x-on:livewire-upload-error="uploading = false; progress = 0; uploadFailed = true"
                                            x-on:livewire-upload-progress="progress = $event.detail.progress"
                                            :class="{ 'is-dragging': dragging }">
                                            @if(!$paymentProof)
                                            <input type="file" wire:model="paymentProof" accept="image/png, image/jpeg"
                                                class="payment-dropzone-input" aria-label="Seleccionar o arrastrar captura de pantalla del pago">
                                            <i class="fas fa-cloud-upload-alt payment-dropzone-icon" aria-hidden="true"></i>
                                            <span class="payment-dropzone-text">Arrastra tu captura aquí<br>o haz clic para seleccionarla</span>
                                            @else
                                            <img src="{{ $paymentProof->temporaryUrl() }}" alt="Vista previa de la captura" class="payment-dropzone-preview">
                                            <button type="button" wire:click="$set('paymentProof', null)" class="payment-proof-remove-btn" aria-label="Quitar captura de pantalla">
                                                <i class="fas fa-times"></i>
                                            </button>
                                            @endif
                                        </div>

                                        <div class="payment-progress-bar" x-show="uploading" style="display: none;">
                                            <div class="payment-progress-bar-fill" :style="`width: ${progress}%`"></div>
                                        </div>
                                        @error('paymentProof') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div x-show="$store.qrLightbox.open" style="display: none;">

                        <div style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(0,0,0,0.85); backdrop-filter: blur(5px); z-index: 99999;"
                            class="d-flex justify-content-center align-items-center"
                            x-transition.opacity.duration.300ms
                            @click.self="$store.qrLightbox.open = false"
                            @keydown.escape.window="$store.qrLightbox.open = false">

                            <button type="button"
                                @click="$store.qrLightbox.open = false"
                                style="position: absolute; top: 30px; right: 40px; background: transparent; border: none; color: white; opacity: 0.8; font-size: 2.5rem; cursor: pointer; z-index: 100000; padding: 10px;"
                                onmouseover="this.style.opacity='1'"
                                onmouseout="this.style.opacity='0.8'">
                                <x-icon-close />
                            </button>

                            <img :src="$store.qrLightbox.url" alt="QR Ampliado" class="rounded-4 shadow-lg" style="max-width: 90vw; max-height: 85vh; object-fit: contain;">

                        </div>
                    </div>
                </div>
                @endif

            </div>
            <div class="col-lg-5 position-sticky" style="top: 20px;">
                <h3 class="fw-semibold mb-4" style="color: #2b170f;">Resumen de compra</h3>
                <div class="checkout-card p-4">

                    <div class="mb-4" x-data="{ productosOpen: false }">
                        <button type="button" @click="productosOpen = !productosOpen" class="d-flex align-items-center justify-content-between w-100 border-0 bg-transparent p-0 text-start">
                            <span class="fw-semibold text-dark text-nowrap">Productos ({{ count($cartItems) }})</span>
                            <span class="d-flex align-items-center gap-2 ms-2">
                                @if($this->totalProductosOriginal() > $subtotal)
                                <span class="text-muted text-nowrap" style="text-decoration: line-through;">S/ {{ number_format($this->totalProductosOriginal(), 2) }}</span>
                                @endif
                                <span class="fw-semibold text-dark text-nowrap">S/ {{ number_format($subtotal, 2) }}</span>
                                <i class="fas fa-chevron-down btn-change-selection-icon text-muted" :class="{ 'is-open': productosOpen }"></i>
                            </span>
                        </button>

                        <div x-show="productosOpen" x-collapse>
                            @foreach($cartItems as $item)
                            <div class="d-flex align-items-center mt-3 pb-3 border-bottom">
                                <div style="width: 60px; height: 60px; flex-shrink: 0;">
                                    <img src="{{ asset($item['image']) }}" alt="{{ $item['name'] }}" class="rounded w-100 h-100" style="object-fit: cover;">
                                </div>
                                <div class="ms-3 checkout-product-name-col">
                                    <x-truncate-tooltip :text="$item['name']" class="mb-0 fw-semibold checkout-product-name" />
                                    <small class="text-muted d-block" style="font-size: var(--text-sm);">
                                        @if($item['variant'])
                                        {{ $item['variant'] }} &middot; Cant: {{ $item['qty'] }} Und.
                                        @else
                                        Cant: {{ $item['qty'] }} Und.
                                        @endif
                                    </small>
                                </div>
                                <span class="d-flex align-items-center gap-1 text-nowrap ms-2 checkout-product-price">
                                    @if($item['original_price'] > $item['price'])
                                    <span class="product-card-old-price">S/ {{ number_format($item['original_price'] * $item['qty'], 2) }}</span>
                                    @endif
                                    <span class="fw-semibold">S/ {{ number_format($item['price'] * $item['qty'], 2) }}</span>
                                </span>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="order-summary-totals">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-medium text-dark">S/ {{ number_format($subtotal, 2) }}</span>
                        </div>

                        {{-- Envío/Promoción: se recalculan al cambiar dirección, opción de entrega, o
                             guardar una dirección nueva -- durante ese recálculo se oculta el monto
                             (viejo o nuevo) y se muestra un skeleton, para no parpadear un valor que
                             luego cambia (ver Checkout::promocionEnvioGratis()). --}}
                        <div wire:loading.remove wire:target="deliveryOption,selectedAddressId,guardarNuevaDireccion">
                            <div class="d-flex justify-content-between {{ $this->promocionEnvioGratis() > 0 ? 'mb-2' : 'mb-3 pb-3 border-bottom' }}">
                                <span class="text-muted">Envío</span>
                                <span class="fw-medium {{ $costoEnvio > 0 ? 'text-dark' : 'text-success' }}">{{ $costoEnvio > 0 ? 'S/ ' . number_format($costoEnvio, 2) : 'Gratis' }}</span>
                            </div>
                            @if($this->promocionEnvioGratis() > 0)
                            <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                                <span class="text-success">Promoción de envío GRATUITO</span>
                                <span class="fw-medium text-success">-S/ {{ number_format($this->promocionEnvioGratis(), 2) }}</span>
                            </div>
                            @endif
                        </div>

                        @if($couponDiscount > 0)
                        <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                            <span class="text-success">Cupón "{{ $appliedCouponCode }}"</span>
                            <span class="fw-medium text-success">-S/ {{ number_format($couponDiscount, 2) }}</span>
                        </div>
                        @endif

                        <div wire:loading.block wire:target="deliveryOption,selectedAddressId,guardarNuevaDireccion" class="mb-3 pb-3 border-bottom">
                            <div class="d-flex justify-content-between mb-2">
                                <div class="skeleton" style="height: 14px; width: 60px;"></div>
                                <div class="skeleton" style="height: 14px; width: 70px;"></div>
                            </div>
                            <div class="d-flex justify-content-between">
                                <div class="skeleton" style="height: 14px; width: 170px;"></div>
                                <div class="skeleton" style="height: 14px; width: 80px;"></div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-semibold text-dark">Total a Pagar</span>
                            <span class="fw-bold text-dark">S/ {{ number_format($total, 2) }}</span>
                        </div>

                        @if($stage === 'pago')
                        <div wire:key="resumen-pago">
                            <div class="mb-4 pb-4 border-bottom">
                                <label class="fw-semibold text-dark mb-2 d-block">Cupón de descuento</label>
                                @if($appliedCouponCode)
                                <div class="d-flex align-items-center justify-content-between p-2 border rounded">
                                    <span class="text-success"><i class="fas fa-tag me-1"></i> "{{ $appliedCouponCode }}" aplicado</span>
                                    <button type="button" wire:click="quitarCupon" wire:loading.attr="disabled" wire:target="quitarCupon" class="btn btn-link btn-sm text-danger p-0">Quitar</button>
                                </div>
                                @else
                                <div x-data="{ hasText: {{ $couponCode !== '' ? 'true' : 'false' }} }">
                                    <div class="d-flex gap-2">
                                        <div class="coupon-input-wrap flex-grow-1">
                                            <input type="text" wire:model="couponCode" wire:keydown.enter.prevent="aplicarCupon" placeholder="Ingresa el código" maxlength="50"
                                                oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
                                                x-on:input="hasText = $event.target.value.length > 0"
                                                :class="{ 'is-invalid': hasText && @js($errors->has('couponCode')) }"
                                                class="form-control coupon-input">
                                            <div class="coupon-input-icons">
                                                <button type="button" x-show="hasText" x-cloak x-on:click="hasText = false" wire:click="$set('couponCode', '')" class="coupon-input-clear-btn" aria-label="Limpiar cupón">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <button type="button" wire:click="aplicarCupon" wire:loading.attr="disabled" wire:target="aplicarCupon" class="btn btn-coupon-apply text-nowrap">
                                            <span wire:loading.remove wire:target="aplicarCupon">Aplicar</span>
                                            <span wire:loading.flex wire:target="aplicarCupon" class="align-items-center gap-2">
                                                <span class="btn-coupon-apply-spinner"></span>
                                            </span>
                                        </button>
                                    </div>
                                    @error('couponCode') <span class="text-danger small fw-medium d-block mt-2" x-show="hasText" x-cloak>{{ $message }}</span> @enderror
                                </div>
                                @endif
                            </div>

                            <div class="mb-4">

                                @if(! auth()->check() || ! auth()->user()->wants_promotions)
                                <div class="legal-option-container">
                                    <input type="checkbox" id="promoCheck" class="custom-legal-checkbox" wire:model="acceptPromos">
                                    <label for="promoCheck" class="legal-label-text m-0">
                                        Autorizo el envío de promociones personalizadas y ofertas especiales, así como que se me informe sobre la marca, productos y eventos de Herrera.
                                    </label>
                                </div>
                                @endif
                            </div>

                            <p class="text-muted small text-center mb-3" style="line-height: 20px;">
                                Al hacer clic en "Finalizar pedido", confirmas que has leído y aceptas los <a href="{{ route('terminos') }}" target="_blank" class="text-nowrap">Términos y Condiciones</a> de Herrera.
                            </p>

                            {{-- Habilitado solo cuando la verificación del método de pago activo está
                             completa (Yape: 3 dígitos + captura; Plin: captura; BCP/BBVA: 8 dígitos)
                             -- se evalúa con $wire en el cliente (Alpine) para que reaccione al tipear
                             sin esperar un roundtrip al servidor. --}}
                            <button type="button" wire:click="procesarPedido" wire:loading.attr="disabled" wire:target="procesarPedido"
                                x-bind:disabled="
                                ($wire.metodoPago === 'yape' && (! $wire.paymentProof || $wire.yapeCode.filter(d => d !== '').length < 3))
                                || ($wire.metodoPago === 'plin' && ! $wire.paymentProof)
                                || (['bcp', 'bbva'].includes($wire.metodoPago) && $wire.operationCode.filter(d => d !== '').length < 8)
                            "
                                class="btn-step-advance w-100 d-flex justify-content-center align-items-center gap-2 py-3 fw-semibold">
                                <span wire:loading.remove wire:target="procesarPedido">
                                    Finalizar pedido
                                </span>
                                <span wire:loading.flex wire:target="procesarPedido" class="align-items-center gap-2">
                                    <span class="btn-step-advance-spinner"></span> Generando pedido
                                </span>
                            </button>
                        </div>

                        <p class="text-center text-muted small mt-3 mb-0">
                            Al hacer clic, procesaremos tu compra y abriremos WhatsApp para validar tu pago y envío.
                        </p>
                    </div>
                    @else
                    <div wire:key="resumen-entrega">
                        <button type="button" wire:click="irAPago" wire:loading.attr="disabled" wire:target="irAPago" class="btn-step-advance w-100 d-flex justify-content-center align-items-center gap-2 py-3 fw-semibold">
                            <span wire:loading.remove wire:target="irAPago">Continuar</span>
                            <span wire:loading.flex wire:target="irAPago" class="align-items-center gap-2">
                                <span class="btn-step-advance-spinner"></span> Validando
                            </span>
                        </button>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif

    <script>
        // Al pasar de Pago (Step 3) a la pantalla de éxito (Step 4), resetea el scroll --
        // sin esto, si el usuario llegó a "Finalizar pedido" habiendo scrolleado hacia
        // abajo en el formulario de pago, la pantalla de éxito se renderiza en el mismo
        // scroll y el título "¡Pedido Recibido!" queda tapado arriba, fuera de vista.
        // El doble requestAnimationFrame es necesario porque el timeline padre (en
        // /carrito, ver cart-component.blade.php) también escucha 'order-placed' y
        // cambia de step -- si scrolleamos antes de que ese segundo render termine,
        // el navbar sticky-top vuelve a tapar el título cuando el layout crece después.
        window.addEventListener('order-placed', () => {
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    window.scrollTo(0, 0);
                });
            });
        });

        document.addEventListener('intento-abrir-whatsapp', (event) => {
            const url = event.detail.link;
            // Intentamos abrir en pestaña nueva.
            // Si el navegador lo bloquea, el usuario ya estará viendo la pantalla de Éxito con el botón manual.
            setTimeout(() => {
                window.open(url, '_blank');
            }, 100);
        });
    </script>
</div>