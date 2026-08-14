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

        /* Pedido explícito: la card de "Método de Pago" (.checkout-payment-card) y la de
           "Opciones de entrega" (.checkout-delivery-card, ver ambas más abajo en este
           archivo) NO deben resaltar su borde en verde cuando el radio de una opción
           gana foco (elegir Yape/Plin/BCP/BBVA, o un punto de retiro/horario) -- vuelve
           a pisar el border-color por defecto de .checkout-card de arriba. Selector con
           la MISMA especificidad que .checkout-card:focus-within (una clase +
           :focus-within) -- el orden en la hoja de estilos (esta regla va DESPUÉS) es lo
           que la hace ganar, no especificidad extra; si el orden llegara a cambiar algún
           día, agregar especificidad explícita en vez de asumir que el orden solo ya
           alcanza. */
        .checkout-payment-card:focus-within,
        .checkout-delivery-card:focus-within {
            border-color: #eee;
        }

        /* Placeholder de "ningún método elegido todavía" (ver .checkout-payment-info,
           más abajo en este archivo) -- padding propio (no solo py-4 de Bootstrap) para
           que el ícono + 2 líneas de texto no queden pegados a los bordes del panel. */
        .checkout-payment-placeholder {
            padding: 2.5rem 1rem;
        }

        .checkout-payment-placeholder-icon {
            font-size: 40px;
            /* Mismo tono que .variant-picker-handle/.checkout-payment-sheet-handle --
               neutro y cálido (no gris frío de Bootstrap), consistente con el resto de
               la paleta del sitio. */
            color: #e0d5c1;
            margin-bottom: 0.5rem;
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
           position:relative para anclar el botón de ampliar encima del QR. */
        .qr-wrap {
            position: relative;
            width: 140px;
            height: 140px;
            flex-shrink: 0;
        }

        /* Borde gris simple + esquinas redondeadas -- reemplaza el "rounded shadow-sm"
           de Bootstrap que traía antes (radio distinto + sombra). Mismo tono de borde
           sutil que el resto del checkout (var(--color-border-subtle)). */
        .qr-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            background-color: #fff;
            border: 1px solid var(--color-border-subtle);
            border-radius: 12px;
            box-shadow: none;
            cursor: zoom-in;
        }

        /* Botón de ampliar el QR, superpuesto sobre la esquina inferior derecha de
           la imagen (qr-wrap es position:relative), con el mismo margen a ambos
           lados (right = bottom). El estilo visual (fondo blanco, borde sutil, ícono
           con tinte de marca) lo aporta .payment-action-btn, que va combinada con
           esta clase en el HTML -- acá solo se define el posicionamiento absoluto. */
        .qr-zoom-btn {
            position: absolute;
            right: 12px;
            bottom: 12px;
        }

        /* Botón circular base (fondo blanco + borde sutil): lo usan tanto la fila de
           copiar/compartir bajo el titular/teléfono como el botón de ampliar
           superpuesto sobre el QR (combinado con .qr-zoom-btn, que solo aporta el
           position:absolute). El fondo blanco sólido es lo que permite que el ícono
           se lea encima de la imagen del QR. */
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
            background-color: var(--color-bg-white);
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

        /* .btn-step-advance-spinner (usado en "Validando"/"Generando pedido" más
           abajo) vive en public/css/style.css, no acá -- cart-component.blade.php
           (Step 1, "Cargando") también lo necesita y ese <style> de acá todavía
           no está en el DOM en ese punto, ver el comentario en style.css. */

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

        /* Tarjeta "cupón aplicado": reemplaza al input+botón "Aplicar" (ver el
           condicional de appliedCouponCode más abajo) una vez que el cupón es
           válido. Fondo verde suave -- mismo rgba(40,167,69,.1) que ".bg-success-light"
           (public/css/style.css), ya usado en el badge "Envío gratis" de
           product-detail.blade.php, para no inventar un tono nuevo. */
        .coupon-applied-card {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .75rem 1rem;
            border-radius: 10px;
            background-color: rgba(40, 167, 69, .1);
        }

        .coupon-applied-icon {
            flex-shrink: 0;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background-color: #28a745;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .8rem;
        }

        .coupon-applied-info {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
            min-width: 0;
        }

        .coupon-applied-code {
            font-weight: 600;
            color: #2b170f;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .coupon-applied-discount {
            color: var(--color-text-muted);
            font-size: .82rem;
            margin-top: -8px;
        }

        /* Mismo tamaño/tono que .btn-remove de /carrito (cart-component.blade.php)
           -- mismo ícono (x-icon-trash) y mismo criterio de color: nunca rojo por
           defecto, invita al clic; el rojo se reserva para el hover. */
        .coupon-applied-remove {
            flex-shrink: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 8px;
            background-color: transparent;
            color: var(--color-text-muted);
            font-size: 1rem;
            cursor: pointer;
            transition: background-color .15s ease, color .15s ease;
        }

        .coupon-applied-remove:hover {
            background-color: rgba(220, 53, 69, .1);
            color: #dc3545;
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

        /* Botones concisos -- "Guardar cambios"/"Guardar nueva dirección" del form de
           dirección. Mismo alto (48px) y radio (pill) que .btn-step-advance (botón
           "Continuar" del panel "Resumen de compra"), para que ambos midan exactamente
           igual -- solo cambia el color/tamaño horizontal, no la altura ni la forma.
           display:inline-flex + centrado porque, a diferencia de .btn-step-advance
           (que es w-100 y ya centra su contenido vía clases de utilidad en el HTML),
           este botón no lleva esas clases en el markup. */
        .btn-primary-gold {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: var(--color-primary);
            color: var(--color-text-on-accent);
            border: none;
            border-radius: var(--radius-full);
            height: 48px;
            padding: 0 24px;
            font-weight: 600;
            transition: all 0.2s;
        }

        /* Mismo hover que .btn-step-advance (botón "Continuar" del Resumen de compra):
           oscurece el fondo sólido, el texto se mantiene en el color "on-accent". */
        .btn-primary-gold:hover {
            background-color: var(--color-primary-dark);
            color: var(--color-text-on-accent);
        }

        /* "Cancelar" del formulario de dirección: mismo alto/radio/padding que
           .btn-primary-gold (van uno al lado del otro, deben pesar igual en
           layout) pero en outline neutro -- nunca debe competir visualmente
           con "Guardar", que es la acción primaria del par. */
        .btn-cancel-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: transparent;
            color: var(--color-text-muted);
            border: 1px solid var(--color-border-subtle, #e5ded4);
            border-radius: var(--radius-full);
            height: 48px;
            padding: 0 24px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-cancel-outline:hover {
            border-color: var(--color-primary-hover);
            color: #2b170f;
        }

        /* Botones de la pantalla de éxito ("Seguir Comprando" / "Enviar Comprobante"):
           mismo pill (altura 48px, radio completo) que .btn-primary-gold/.btn-cancel-outline
           de arriba y que "Ir al carrito" (.cart-drawer-checkout-btn) / "Seguir comprando"
           (.cart-drawer-btn-text) del drawer -- pero con más padding horizontal (32px vs
           24px, botones sueltos centrados en la pantalla de éxito, no en pareja dentro de
           un form) y sin :hover que invierta el color de fondo/texto (acá el color de
           fondo/borde ya cambia solo, no hace falta ese efecto). Se mantiene como clase
           aparte por ese padding/hover distintos, no por la forma (ya es la misma). */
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

        /* Compresión suave del picker de puntos de retiro (ver el div
           ".pickup-point-picker" en checkout.blade.php, dentro de "Opciones de
           entrega") -- pedido explícito: que al elegir un punto se comprima "suave,
           con un toque premium", no de golpe. Técnica de max-height (no display:none
           ni un condicional del lado del servidor): un nodo que Livewire inserta/quita
           del DOM de golpe en el morph no se puede animar -- este div queda SIEMPRE montado,
           solo cambia la clase .is-open (server-side), así que el morph solo toca un
           atributo class y el navegador sí puede transicionar max-height/opacity con
           normalidad. 1000px de tope: bien por encima de lo que ocupan incluso 8-10
           puntos de retiro en la grilla de 2 columnas (col-md-6) -- solo es el techo
           de la animación, el contenido real nunca se recorta porque siempre entra
           antes de llegar a ese tope. cubic-bezier(0.16, 1, 0.3, 1) ("ease-out-expo"):
           arranca rápido y frena suave, la sensación "premium" pedida, en vez del
           ease lineal por defecto. */
        .pickup-point-picker {
            max-height: 0;
            opacity: 0;
            overflow: hidden;
            transition: max-height 0.45s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.3s ease;
        }

        .pickup-point-picker.is-open {
            max-height: 1000px;
            opacity: 1;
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

        /* Columna de precio (misma fila): ancho fijo -- para que NUNCA sea ella la que
           varíe el espacio disponible para el nombre de una fila a otra. El precio con
           descuento y el tachado van apilados (columna), tachado debajo, ambos
           alineados a la derecha -- no lado a lado como antes. Sin tachado, el precio
           simplemente queda alineado a la derecha dentro de ese mismo ancho. */
        .checkout-product-price {
            display: flex;
            flex: 0 0 auto;
            min-width: 140px;
            flex-direction: column;
            align-items: flex-end;
            gap: 2px;
        }

        .summary-item-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            /* Fondo Snow detrás de la imagen -- productos con PNG de fondo
               transparente se veían "flotando" directo sobre el blanco de la
               página. Si la imagen YA trae un fondo sólido opaco, lo cubre por
               completo y este color simplemente no se nota (no hay doble
               fondo posible). */
            background-color: var(--color-bg-cream);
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
            border: 2px solid var(--color-border-subtle);
            border-radius: var(--radius-lg);
            padding: 15px;
            cursor: pointer;
            transition: border-color 0.2s ease;
        }

        .delivery-option:hover {
            border-color: var(--color-border-box);
            background-color: rgba(var(--color-primary-rgb), 0.035);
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

        /* Tarjetas de "Elegir otra dirección" (Entrega): mismo tratamiento que
           .delivery-option (borde transparente por defecto, borde completo en
           color de marca + tinte suave cuando está seleccionada -- ver :style
           inline con $wire.selectedAddressId en el label) -- paleta del proyecto
           (Stormy Teal), no un color nuevo. position:relative -- ancla el notch
           absolute de .address-favorita-badge (ver abajo). */
        .address-option {
            position: relative;
            border: 2px solid var(--color-border-subtle);
            border-radius: 16px;
            padding: 15px;
            cursor: pointer;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        .address-option:hover {
            border-color: var(--color-primary);
            background-color: rgba(var(--color-primary-rgb), 0.035);
        }

        /* Grid de 2 tarjetas por fila (antes: lista apilada en 1 columna). Colapsa
           a 1 columna en mobile, mismo breakpoint que Bootstrap usa para "sm". */
        .address-options-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        @media (max-width: 575.98px) {
            .address-options-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Badge "Dirección favorita": mismo tratamiento tonal que .badge-default-soft
           del catálogo de productos (Golden Bronze suave) -- lo distingue del acento
           Stormy Teal que ya usa el borde de selección, sin sumar un color nuevo a
           la paleta. 8px de radio, igual que .pd-badge (ver style.css). Notch sobre
           el borde superior: mismo patrón que ".pd-variant-discount-badge"
           (position:absolute + top negativo = la mitad de su alto, para quedar
           centrado sobre la línea del borde en vez de "flotando" dentro de la
           tarjeta). */
        .address-favorita-badge {
            position: absolute;
            top: -10px;
            left: 12px;
            display: inline-flex;
            align-items: center;
            height: 20.6px;
            padding: 0 8px;
            border-radius: 8px;
            background-color: rgba(var(--color-primary-rgb), 1);
            color: var(--color-bg-white);
            border: 1px solid rgba(var(--color-primary-hover-rgb), 0.35);
            font-size: 0.7rem;
            font-weight: 500;
            white-space: nowrap;
            z-index: 2;
        }

        /* Divider entre la fila de nombre+íconos y el resumen (calle, distrito, etc.)
           de cada tarjeta de dirección -- mismo criterio que .pd-divider
           (product-detail.blade.php) / .mis-pedidos-divider: <hr> propio, sin el
           margin/color por defecto que trae del navegador. */
        .address-option-divider {
            border: none;
            border-top: 1px solid var(--color-border-subtle, #e5ded4);
            margin: 10px 0 8px;
        }

        /* Resumen de la dirección dentro de la tarjeta: antes era <small>, que trae
           un font-size más chico por defecto del navegador -- ahora <span> con
           tamaño/peso explícitos acá, mismo --text-sm (14px, texto secundario) que
           ya usa el resto del sitio, en vez de heredar el de <small>. */
        .address-option-summary {
            font-size: var(--text-sm);
            font-weight: 400;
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

        /* Bottom sheet de método de pago en mobile (reemplaza al acordeón anterior
           basado en "order"/display:contents -- mismo objetivo: el panel de
           QR/datos bancarios queda asociado al método activo en vez de fijo al
           final, pero ahora como hoja que sube desde abajo en vez de reordenar la
           lista). SOLO mobile -- en desktop (>=768px) este media query no existe,
           .checkout-payment-info sigue siendo la columna .col-md-8 normal, visible
           siempre debajo de la lista, layout intacto.

           Mecanismo: .checkout-payment-info (el MISMO bloque que ya renderiza el
           servidor para desktop, sin duplicar contenido) pasa a position:fixed
           pegado al borde inferior, oculto por defecto (translateY(100%)) y
           revelado con la clase .is-sheet-open -- ver :class en el propio div y
           x-on:click en cada .payment-option (checkout.blade.php). Las
           --payment-btn-order/--payment-info-order que el PHP sigue calculando
           más abajo (para $metodoPagoIndex) quedan sin efecto visual en mobile
           acá abajo a propósito -- no se tocó ese cálculo (no es parte de este
           cambio), simplemente el mecanismo de posicionamiento mobile ya no lo
           usa. */
        @media (max-width: 767.98px) {
            .checkout-payment-sheet-overlay {
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, .6);
                z-index: 1060;
                opacity: 0;
                pointer-events: none;
                transition: opacity .25s ease;
            }

            .checkout-payment-sheet-overlay.is-open {
                opacity: 1;
                pointer-events: auto;
            }

            .checkout-payment-info {
                position: fixed;
                left: 0;
                right: 0;
                bottom: 0;
                z-index: 1061;
                /* max-height (NO height fija): el sheet crece/se achica según el
                   contenido real de cada método (Yape con QR es más alto que BCP,
                   solo datos bancarios) -- 85vh es únicamente el tope antes de que
                   entre en juego el scroll interno de la línea de abajo (overflow-y),
                   nunca un alto que el sheet deba llenar siempre. */
                max-height: 85vh;
                overflow-y: auto;
                background-color: var(--color-modal-bg, #fff);
                border-radius: var(--radius-xl, 20px) var(--radius-xl, 20px) 0 0;
                box-shadow: 0 -10px 40px rgba(0, 0, 0, .18);
                transform: translateY(100%);
                transition: transform .3s ease;
                /* Padding explícito (pedido: 16px a los lados, 24px abajo) -- pisa el
                   padding que .col-md-8 (Bootstrap, .row.g-4) trae por defecto, que
                   acá ya no aplica: el sheet dejó de ser una columna dentro de la fila,
                   es su propia caja position:fixed. 12px arriba, no 16px: dale aire al
                   handle (.checkout-payment-sheet-handle, más abajo) sin quedar tan
                   pegado al borde superior redondeado. */
                margin-top: 0;
                padding: 12px 16px 24px;
            }

            .checkout-payment-info.is-sheet-open {
                transform: translateY(0);
            }

            /* padding vertical (no cambia el ancho/alto visual de la barra, solo agranda
               el área real de agarre -- el div sigue centrado por margin:auto, el
               padding solo lo hace más alto/ancho para mouse/touch sin tocar cómo se ve,
               ver background-clip abajo) + cursor grab/grabbing (:active, mientras el
               mouse está presionado) + touch-action:none (el navegador NO debe
               interpretar el primer touchmove como scroll de la página -- CSS puro, no
               depende de que preventDefault() en JS llegue a tiempo, que en listeners
               .window puede ir passive por default). */
            .checkout-payment-sheet-handle {
                /* box-sizing: content-box, no border-box (que es el reset global de
                   Bootstrap) -- si no, el padding de abajo se comería el width/height
                   fijos hasta dejarlos en 0 en vez de agrandar la caja hacia afuera. */
                box-sizing: content-box;
                width: 42px;
                height: 4px;
                border-radius: 2px;
                background-color: #d6dadd;
                margin: 0 auto 1rem;
                padding: 10px 40px;
                background-clip: content-box;
                cursor: grab;
                touch-action: none;
            }

            .checkout-payment-sheet-handle:active {
                cursor: grabbing;
            }
        }
    </style>

    {{-- wire:key en los dos hermanos de este @if/@else: son árboles de DOM muy
         distintos (winstate vs. formulario de entrega/pago completo) bajo el
         mismo tag <div> y el mismo padre -- sin una key explícita, morphdom
         intenta parchear uno sobre el otro nodo por nodo en vez de reemplazar
         el subárbol entero, y revienta a mitad de camino (mismo síntoma ya
         documentado en este archivo: la respuesta de /livewire/update trae el
         HTML correcto pero el DOM del navegador no llega a actualizarse).
         Mismo patrón que "checkout-col7-entrega"/"checkout-col7-pago" y
         "resumen-entrega"/"resumen-pago" más abajo en este mismo archivo. --}}
    @if($isSuccess)
    <div class="container pb-5 fade-in-up" style="max-width: 800px;" wire:key="checkout-winstate">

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
                            <div class="order-tracker-line {{ $trackerStep > $n ? 'is-done' : '' }}">
                    </div>
                    @endif
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="row g-5 mb-4">
        <div class="col-lg-5 mx-auto checkout-summary-match-width">
            <p class="d-flex align-items-center gap-2 mb-3">
                <span class="material-symbols-rounded material-symbols-filled text-gold" aria-hidden="true">local_shipping</span>
                <span class="text-muted">{{ $savedDireccionLabel }}: <strong class="text-brown">{{ $savedDireccionValor }}</strong></span>
            </p>
            <p class="d-flex align-items-center gap-2 mb-3">
                <span class="material-symbols-rounded material-symbols-filled text-gold" aria-hidden="true">receipt_long</span>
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
                                Presentación: {{ $item['variant'] }} &middot; Cant: {{ $item['qty'] }} Und.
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
                    <span class="text-brown text-nowrap">S/ {{ number_format($savedSubtotal, 2) }}</span>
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
<div class="container py-3" wire:key="checkout-flujo">
    <div class="row g-5">
        <div class="col-lg-7">
            @if($stage === 'pago')
            <h3 class="fw-bold mb-4" style="color: #2b170f;">Método de Pago</h3>
            @else
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                <h3 class="fw-bold mb-0" style="color: #2b170f;">Información de entrega</h3>
                @if($addressConfirmed && $hasSavedAddresses)
                <button type="button" wire:click="toggleAddressSwitcher" class="btn-change-selection">
                    <span class="btn-change-selection-text">Elegir otra dirección</span>
                    <span class="material-symbols-rounded material-symbols-filled btn-change-selection-icon {{ $showAddressSwitcher ? 'is-open' : '' }}">keyboard_arrow_down</span>
                </button>
                @endif
            </div>
            @endif

            @if($stage === 'entrega')
            <div wire:key="checkout-col7-entrega">
                <div class="checkout-card p-4">
                    @if(!$addressConfirmed)
                    <h5 class="fw-semibold mb-4 d-flex align-items-center" style="color: #2b170f;">
                        {{ $editingAddressId ? 'Editar dirección' : 'Agregar nueva dirección' }}
                    </h5>
                    {{-- Mismas clases que el formulario de "Crear cuenta" del modal de auth
                             (auth-modal-floating / componente floating-input, ver
                             auth-modal.blade.php) -- ese bloque de estilos se carga globalmente vía
                             el componente Livewire auth-modal, montado en layouts/app.blade.php, así
                             que reutilizarlo acá no duplica CSS. Los 3 selects (Departamento/
                             Provincia/Distrito) siguen el mismo patrón que el select "Tipo Doc." del
                             registro: wrapper auth-modal-floating con :class="has-value/is-invalid"
                             entangleado a Livewire, porque un select nativo nunca matchea
                             ":placeholder-shown" (ver comentario en auth-modal.blade.php). Los campos
                             de texto reutilizan directamente el componente floating-input, ya usado
                             por el registro. --}}
                    <div class="row g-3" x-data="{
                                formDepartamentoId: @entangle('formDepartamentoId').live,
                                formProvinciaId: @entangle('formProvinciaId').live,
                                formDistritoId: @entangle('formDistritoId').live,
                                touchedDepartamento: false,
                                touchedProvincia: false,
                                touchedDistrito: false,
                            }">
                        <div class="col-md-6">
                            <div class="auth-modal-floating" :class="{ 'has-value': formDepartamentoId !== null && formDepartamentoId !== '', 'is-invalid': touchedDepartamento && (formDepartamentoId === null || formDepartamentoId === '') }">
                                <select wire:model.live="formDepartamentoId" id="formDepartamentoId" class="form-select" required
                                    @blur="touchedDepartamento = true" @change="touchedDepartamento = true">
                                    <option value="" aria-label="Departamento"></option>
                                    @foreach(\App\Support\Ubigeo::departamentos() as $dep)
                                    <option value="{{ $dep['id'] }}">{{ $dep['nombre'] }}</option>
                                    @endforeach
                                </select>
                                <label for="formDepartamentoId">Departamento <span class="text-danger">*</span></label>
                                <div class="auth-modal-error-slot">
                                    @error('formDepartamentoId') <span class="auth-modal-error"><span class="auth-modal-error-dot"></span>{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="auth-modal-floating" :class="{ 'has-value': formProvinciaId !== null && formProvinciaId !== '', 'is-invalid': touchedProvincia && (formProvinciaId === null || formProvinciaId === '') }">
                                <select wire:model.live="formProvinciaId" id="formProvinciaId" class="form-select" required @if(empty($provinciasDisponibles)) disabled @endif
                                    @blur="touchedProvincia = true" @change="touchedProvincia = true">
                                    <option value="" aria-label="Provincia"></option>
                                    @foreach($provinciasDisponibles as $prov)
                                    <option value="{{ $prov['id'] }}">{{ $prov['nombre'] }}</option>
                                    @endforeach
                                </select>
                                <label for="formProvinciaId">Provincia <span class="text-danger">*</span></label>
                                <div class="auth-modal-error-slot">
                                    @error('formProvinciaId') <span class="auth-modal-error"><span class="auth-modal-error-dot"></span>{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="auth-modal-floating" :class="{ 'has-value': formDistritoId !== null && formDistritoId !== '', 'is-invalid': touchedDistrito && (formDistritoId === null || formDistritoId === '') }">
                                <select wire:model.live="formDistritoId" id="formDistritoId" class="form-select" required @if(empty($distritosDisponibles)) disabled @endif
                                    @blur="touchedDistrito = true" @change="touchedDistrito = true">
                                    <option value="" aria-label="Distrito"></option>
                                    @foreach($distritosDisponibles as $dist)
                                    <option value="{{ $dist['id'] }}">{{ $dist['nombre'] }}</option>
                                    @endforeach
                                </select>
                                <label for="formDistritoId">Distrito <span class="text-danger">*</span></label>
                                <div class="auth-modal-error-slot">
                                    @error('formDistritoId') <span class="auth-modal-error"><span class="auth-modal-error-dot"></span>{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <x-floating-input model="formCelular" :value="$formCelular" label="Celular" type="tel" required maxlengthExpr="9" />
                        </div>
                        <div class="col-md-8">
                            <x-floating-input model="formCalle" :value="$formCalle" label="Calle" required />
                        </div>
                        <div class="col-md-4">
                            <x-floating-input model="formNumero" :value="$formNumero" label="Número" required />
                        </div>
                        <div class="col-md-6">
                            <x-floating-input model="formInterior" :value="$formInterior" label="Dpto / Casa / Oficina (opcional)" />
                        </div>
                        <div class="col-md-6">
                            <x-floating-input model="formLabel" :value="$formLabel" label='Nombre para esta dirección (ej. "Casa")' :required="\Illuminate\Support\Facades\Auth::check()" />
                        </div>
                        <div class="col-12">
                            <x-floating-input model="formReferencia" :value="$formReferencia" label="Referencia (opcional, ej. frente al parque, casa celeste)" />
                        </div>
                        @auth
                        <div class="col-12">
                            <div class="legal-option-container">
                                <input type="checkbox" id="formFavorita" class="custom-legal-checkbox" wire:model="formFavorita">
                                <label for="formFavorita" class="legal-label-text m-0">Guardar como dirección favorita</label>
                            </div>
                        </div>
                        @endauth
                        <div class="col-12 d-flex flex-wrap justify-content-end gap-2">
                            {{-- Solo tiene sentido si hay una vista de Entrega confirmada a la
                                     que volver -- si es la primera dirección del usuario (sin
                                     direcciones guardadas todavía) no hay nada que cancelar. --}}
                            @if($hasSavedAddresses)
                            <button type="button" wire:click="cancelarFormularioDireccion" class="btn-cancel-outline">
                                Cancelar
                            </button>
                            @endif
                            <button type="button" wire:click="guardarNuevaDireccion" class="btn-primary-gold">
                                <span wire:loading.remove wire:target="guardarNuevaDireccion">{{ $editingAddressId ? 'Guardar cambios' : 'Guardar nueva dirección' }}</span>
                                <span wire:loading wire:target="guardarNuevaDireccion"><span class="material-symbols-rounded icon-spin">progress_activity</span> Guardando</span>
                            </button>
                        </div>
                        <div class="col-12">
                            @error('addressConfirmed') <span class="text-danger small d-block mt-2">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    @else
                    {{-- Botón "Elegir otra dirección" ahora vive junto al título "Información
                             de entrega" (arriba) -- este párrafo ya no comparte fila con él. Se
                             oculta mientras el switcher está abierto: repetía la misma dirección
                             justo encima de "Elige dónde quieres recibir tu compra" (bug reportado),
                             y el listado de abajo ya deja claro cuál es la seleccionada. --}}
                    @unless($showAddressSwitcher)
                    <p class="text-muted mb-2">{{ $this->direccionActivaResumen() }}</p>
                    @endunless

                    @if($showAddressSwitcher)
                    {{-- Sin mt-3 acá a propósito: este bloque es lo primero que se pinta
                         dentro de .checkout-card p-4 cuando el switcher está abierto (el
                         resumen de arriba se oculta, ver @unless de arriba), así que debe
                         arrancar pegado al borde superior del card -- misma altura que
                         "Productos (N)" en la tarjeta "Resumen de compra" de al lado (bug
                         reportado: con mt-3 quedaba más abajo). --}}
                    <div>
                        {{-- Misma clase que el span "Productos (N)" del Resumen de compra
                             (checkout.blade.php, tarjeta derecha) -- no solo se ve parecido,
                             es la clase idéntica (fw-semibold text-dark text-nowrap). --}}
                        <p class="fw-semibold text-dark text-nowrap mb-3">Elige dónde quieres recibir tu compra</p>

                        <button type="button" wire:click="$set('selectedAddressId', '__new__')" class="btn-change-selection mb-3">
                            <span class="material-symbols-rounded material-symbols-filled btn-change-selection-icon">add</span>
                            <span class="btn-change-selection-text">Agregar nueva dirección</span>
                        </button>

                        {{-- sortByDesc('es_favorita'): la favorita siempre primero (antes
                                 aparecía al final, en el orden en que vino de BD) -- solo cambia
                                 el orden de PINTADO acá, $userAddresses en el componente queda
                                 intacto para no tocar selección/edición/borrado. --}}
                        <div class="address-options-grid">
                            @foreach($userAddresses->sortByDesc('es_favorita') as $addr)
                            {{-- style estático (además del :style de Alpine, mismo hueco que el
                                 timeline/opciones de entrega): sin esto, el borde de "seleccionada"
                                 no aparece hasta que Alpine hidrata este panel recién expandido. --}}
                            <label class="address-option d-block m-0"
                                @if($selectedAddressId==$addr->id) style="border-color: var(--color-primary);" @endif
                                :style="$wire.selectedAddressId == {{ $addr->id }} ? 'border-color: var(--color-primary);' : ''">
                                @if($addr->es_favorita)
                                <span class="address-favorita-badge">Dirección favorita</span>
                                @endif
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <input type="radio" wire:model.live="selectedAddressId" value="{{ $addr->id }}" class="form-check-input mt-0 flex-shrink-0">
                                        <span class="fw-semibold text-dark">{{ $addr->label }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-shrink-0" onclick="event.stopPropagation()">
                                        <button type="button" wire:click="editarDireccion({{ $addr->id }})" class="btn-remove" aria-label="Editar dirección" title="Editar dirección">
                                            <x-icon-pencil />
                                        </button>
                                        <button type="button" wire:click="eliminarDireccion({{ $addr->id }})" wire:confirm="¿Eliminar esta dirección?" class="btn-remove" aria-label="Eliminar dirección" title="Eliminar dirección">
                                            <x-icon-trash />
                                        </button>
                                    </div>
                                </div>
                                <hr class="address-option-divider">
                                <span class="address-option-summary text-muted d-block">{{ $addr->textoResumen() }}</span>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    @endif
                </div>

                @if($addressConfirmed)
                {{-- checkout-delivery-card: mismo motivo que checkout-payment-card (ver
                         :focus-within más arriba en el <style>) -- elegir un punto de retiro/
                         horario (el radio de adentro gana foco al hacer click/tap) no debe
                         resaltar el borde de TODA la card completa. --}}
                <div class="checkout-card checkout-delivery-card p-4">
                    <div class="checkout-subblock">
                        <h6 class="fw-semibold mb-4" style="color: #2b170f;">Opciones de entrega</h6>
                        <div class="d-flex flex-column gap-3">
                            @php $puntoSugerido = \App\Models\PickupPoint::find($selectedPickupPointKey); @endphp
                            @if($puntoSugerido)
                            {{-- style estático (además del :style de Alpine, que sigue igual): sin
                                 esto, el borde que marca la opción elegida no aparece hasta que
                                 Alpine hidrata -- mismo hueco que el círculo del timeline (ver
                                 cart-component.blade.php). Alpine, en su primera pasada, recalcula
                                 este mismo valor y lo reafirma -- no hay conflicto, solo se adelanta
                                 el primer paint. --}}
                            <label class="delivery-option d-flex justify-content-between align-items-start m-0"
                                @if($deliveryOption==='retiro' ) style="border-color: var(--color-primary);" @endif
                                :style="$wire.deliveryOption == 'retiro' ? 'border-color: var(--color-primary);' : ''">
                                <div class="d-flex align-items-start gap-3">
                                    <input type="radio" wire:model.live="deliveryOption" value="retiro" class="form-check-input mt-1 flex-shrink-0">
                                    <div>
                                        <span class="d-block fw-semibold text-dark">{{ $puntoSugerido->name }}</span>
                                        <small class="text-muted d-block">{{ $puntoSugerido->address }}</small>
                                        <small class="text-muted d-block">{{ $puntoSugerido->schedule_text }}</small>
                                        <small class="text-muted d-block mb-1">Disponible desde el {{ \Carbon\Carbon::parse($pickupDate)->locale('es')->translatedFormat('d \d\e F') }}</small>
                                        <button type="button" wire:click="$toggle('showPickupPointPicker')" class="btn-change-selection">
                                            <span class="btn-change-selection-text">Elegir otro punto de retiro</span>
                                            <span class="material-symbols-rounded material-symbols-filled btn-change-selection-icon {{ $showPickupPointPicker ? 'is-open' : '' }}">keyboard_arrow_down</span>
                                        </button>
                                        {{-- SIEMPRE en el DOM (ya no @if($showPickupPointPicker)/@endif) --
                                                 pedido explícito: que se comprima "suave, con un toque premium"
                                                 al elegir un punto (updatedSelectedPickupPointKey() en
                                                 Checkout.php cierra showPickupPointPicker apenas se selecciona
                                                 uno). Con @if, Livewire insertaba/quitaba el nodo ENTERO del DOM
                                                 en el morph -- sin nodo no hay nada que animar, por eso se sentía
                                                 de golpe. Acá la caja queda siempre montada y es la clase
                                                 .is-open (server-side, ver $showPickupPointPicker abajo) la que
                                                 dispara la transición CSS de .pickup-point-picker (ver <style> al
                                                 inicio del archivo) -- funciona igual tanto si se abre/cierra con
                                                 el botón de arriba como si se cierra solo al elegir un punto,
                                                 porque en ambos casos es el MISMO morph de una clase, nunca un
                                                 nodo que aparece/desaparece. --}}
                                        <div class="pickup-point-picker {{ $showPickupPointPicker ? 'is-open' : '' }}" onclick="event.stopPropagation()">
                                            <div class="row g-2 mt-1">
                                                @foreach(\App\Models\PickupPoint::where('active', true)->get() as $point)
                                                <div class="col-md-6">
                                                    <label class="delivery-option pickup-point-card d-block m-0 h-100"
                                                        @if($selectedPickupPointKey==$point->id) style="border-color: var(--color-primary); background-color: #fffdf9;" @endif
                                                        :style="$wire.selectedPickupPointKey == {{ $point->id }} ? 'border-color: var(--color-primary); background-color: #fffdf9;' : ''">
                                                        <input type="radio" wire:model.live="selectedPickupPointKey" value="{{ $point->id }}" class="form-check-input mt-0 me-2 flex-shrink-0">
                                                        <span class="d-block fw-semibold text-dark">{{ $point->name }}</span>
                                                        <small class="text-muted d-block">{{ $point->address }}</small>
                                                        <small class="text-muted d-block">{{ $point->schedule_text }}</small>
                                                    </label>
                                                </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <span class="fw-semibold text-nowrap text-success">Gratis</span>
                            </label>
                            @endif

                            @if($shippingZone)
                            <label class="delivery-option d-flex justify-content-between align-items-start m-0"
                                @if($deliveryOption==='domicilio' ) style="border-color: var(--color-primary);" @endif
                                :style="$wire.deliveryOption == 'domicilio' ? 'border-color: var(--color-primary);' : ''">
                                <div class="d-flex align-items-start gap-3">
                                    <input type="radio" wire:model.live="deliveryOption" value="domicilio" class="form-check-input mt-1 flex-shrink-0">
                                    <div>
                                        <span class="d-block fw-semibold text-dark">Despacho Programado</span>
                                        <small class="text-muted d-block">{{ $shippingZone->eta_text }}</small>
                                        <small class="text-muted d-block mb-1">Entrega estimada el {{ \Carbon\Carbon::parse($deliveryDate)->locale('es')->translatedFormat('d \d\e F') }}, {{ $this->horarioLabel($deliveryTimeSlot) }}</small>
                                        <button type="button" wire:click="$toggle('showDeliveryDatePicker')" class="btn-change-selection">
                                            <span class="btn-change-selection-text">Cambiar fecha u horario</span>
                                            <span class="material-symbols-rounded material-symbols-filled btn-change-selection-icon {{ $showDeliveryDatePicker ? 'is-open' : '' }}">keyboard_arrow_down</span>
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
            {{-- SIN x-init acá a propósito: el bottom sheet de mobile (.checkout-payment-info,
                     ver :class más abajo) solo se abre por una interacción real del cliente
                     (x-on:click de cada .payment-option, más abajo) -- $store.checkoutUI.
                     paymentSheetOpen arranca en false (ver layouts/app.blade.php). Además,
                     ya NO hay ningún método preseleccionado al llegar acá (pedido explícito
                     -- ver Checkout::mount(), $this->metodoPago arranca en null), así que
                     tampoco habría nada que mostrar todavía aunque se abriera solo. En
                     desktop el CSS de .is-sheet-open no aplica de todos modos -- solo existe
                     dentro del @media mobile de más arriba -- pero ahí el panel muestra un
                     placeholder ("Selecciona un método de pago...") hasta que el cliente
                     elija uno, ver el @else de $metodoActivo más abajo. --}}
            <div wire:key="checkout-col7-pago">
                {{-- checkout-payment-card (encima de checkout-card): apaga puntualmente el
                         borde verde de :focus-within (ver regla de .checkout-card arriba, cerca
                         del inicio del <style>) para ESTA card -- pedido explícito: elegir un
                         método de pago (el radio adentro gana foco al hacer click/tap) no debe
                         resaltar el borde de TODA la card completa como si fuera un estado de
                         validación. El resto de checkout-card (dirección, entrega, etc.) NO se
                         toca -- ahí :focus-within sigue igual que antes. --}}
                <div class="checkout-card checkout-payment-card p-4">
                    {{-- Overlay del bottom sheet (mobile) -- fuera de .checkout-payment-row
                             a propósito, para que su position:fixed no herede ningún stacking
                             context raro de la fila; se queda siempre en el DOM (nunca
                             condicional) para que la opacidad pueda animar en vez de aparecer
                             de golpe, mismo criterio que .variant-picker-overlay. --}}
                    <div class="checkout-payment-sheet-overlay d-md-none" :class="{ 'is-open': $store.checkoutUI.paymentSheetOpen }" @click="$store.checkoutUI.paymentSheetOpen = false"></div>
                    @php
                        // Fuente única para el forelse de abajo Y para el cálculo de
                        // --payment-info-order -- antes se llamaba $this->metodosPago() por
                        // separado en cada lugar (2-3 queries idénticas por render). $metodoPagoIndex
                        // (posición de $metodoPago dentro de esta misma lista, o null si no
                        // matchea ninguna) es lo que decide en qué hueco cae el panel -- ver
                        // .checkout-payment-info más abajo.
                        $metodosPagoList = $this->metodosPago();
                        $metodoPagoIndex = $metodosPagoList->search(fn ($m) => $m->code === $metodoPago);
                        $metodoPagoIndex = $metodoPagoIndex === false ? null : $metodoPagoIndex;
                    @endphp
                    {{-- checkout-payment-row: SOLO usado por el acordeón de mobile (ver
                             @media (max-width: 767.98px) al final del <style> de esta vista) --
                             en desktop no hace nada (el <style> no lo activa), .col-md-4/.col-md-8
                             siguen siendo 2 columnas normales.

                             --payment-info-order (custom property en .checkout-payment-info, más
                             abajo) SE CALCULA ACÁ, en PHP, no con Alpine/JS -- versión anterior lo
                             hacía con x-data/x-effect leyendo $store.checkoutUI.pendingMetodoPago,
                             y el panel quedaba siempre pegado al FINAL en vez de debajo del método
                             activo (bug reportado, confirmado en vivo). Elegir un método YA dispara
                             un roundtrip real al servidor (wire:model.live="metodoPago" en el radio
                             de abajo, sin .live opcional) -- el contenido del panel (QR/datos
                             bancarios) de por sí espera esa respuesta para cambiar, así que la
                             posición bien puede esperarla también: nada que ganar con Alpine
                             reactivo acá, y sí algo real que perder (mismo tipo de carrera
                             Livewire+Alpine ya documentada en este archivo, ver "OJO 2" más abajo,
                             sobre x-data que no sobrevive un morph a mitad de camino). Server-side
                             puro: se recalcula fresco en CADA render, nunca puede quedar
                             desincronizado del HTML que lo acompaña. --}}
                    <div class="row g-4 checkout-payment-row">
                        <div class="col-md-4 checkout-payment-methods-col">
                            <div class="d-flex flex-column gap-3 checkout-payment-methods-list">
                                {{-- Métodos de pago gestionados desde Filament (Ventas > Métodos de
                                         pago) -- ver App\Models\PaymentMethod. Antes eran 4 <label> fijos
                                         (Yape/Plin/BCP/BBVA) hardcodeados acá mismo.

                                         checkout-payment-col-locked va en CADA <label> (no en .col-md-4,
                                         a diferencia de antes): en mobile .col-md-4 pasa a
                                         display:contents (ver el <style> más abajo) y un elemento sin
                                         caja propia no puede bloquear pointer-events/opacity -- sin esto,
                                         con $stockIssues sin resolver estos botones habrían quedado
                                         clickeables de nuevo en mobile. Puesta en cada botón individual
                                         funciona igual en desktop (mismo resultado visual que antes, sin
                                         el doble-opacity que hubiera dado dejarla en los 2 niveles a la
                                         vez).

                                         --payment-btn-order (custom property, consumida SOLO por el
                                         @media de mobile): posición fija e impar de este botón en la
                                         secuencia -- el panel de info se intercala en los huecos pares
                                         (ver --payment-info-order en .checkout-payment-info, más abajo). --}}
                                @forelse($metodosPagoList as $metodo)
                                <label for="pay-{{ $metodo->code }}"
                                    class="payment-option d-flex align-items-center justify-content-between gap-3 m-0 {{ ! empty($stockIssues) ? 'checkout-payment-col-locked' : '' }}"
                                    style="--payment-btn-order: {{ $loop->index * 2 + 1 }};"
                                    x-on:click="$store.checkoutUI.pendingMetodoPago = '{{ $metodo->code }}'; $store.checkoutUI.paymentSheetOpen = true">
                                    <span class="d-flex align-items-center gap-3">
                                        @if($metodo->logo)
                                        <img src="{{ $metodo->logoUrl() }}" alt="Logo {{ $metodo->name }}" height="30">
                                        @endif
                                        <span class="fw-semibold">{{ $metodo->name }}</span>
                                    </span>
                                    <input type="radio" wire:model.live="metodoPago" id="pay-{{ $metodo->code }}" value="{{ $metodo->code }}" class="form-check-input flex-shrink-0 payment-input m-0" @disabled(! empty($stockIssues))>
                                </label>
                                @empty
                                <div class="alert alert-warning mb-0" role="alert">
                                    No hay métodos de pago disponibles por el momento.
                                </div>
                                @endforelse
                            </div>
                        </div>

                        {{-- checkout-payment-col-locked (ver $stockIssues/revalidarStock(), ahora
                                 llamada también desde irAPago() al entrar a este Step, no solo al hacer
                                 clic en "Finalizar pedido"): si el stock cambió entre que se cargó el
                                 carrito y que se llegó acá, esta columna entera (QR, inputs de
                                 verificación, botón de subida) se apaga -- opacidad + escala de grises +
                                 pointer-events:none (ver style.css), para que el cliente no complete ni
                                 suba una transferencia que corresponde a un pedido que ya no se puede
                                 armar tal cual. El botón "Finalizar pedido" del resumen (aparte, más
                                 abajo) ya se deshabilita solo con @disabled(! empty($stockIssues)) --
                                 esto es el mismo criterio, aplicado acá para que quede claro ANTES de
                                 llegar al botón, no recién al intentar hacer clic en él. A diferencia
                                 de .col-md-4 de arriba, esta columna SÍ se queda con la clase acá (no
                                 se reparte en hijos): nunca pasa a display:contents en mobile (ver el
                                 <style> más abajo), sigue siendo una sola caja siempre.

                                 --payment-info-order (custom property, consumida SOLO por el @media de
                                 mobile, calculada en PHP más arriba -- ver $metodoPagoIndex): hueco
                                 PAR que le corresponde justo después del botón activo. null (ningún
                                 método matchea -- no debería pasar con datos reales, pero
                                 $metodosPagoList podría estar vacía) cae en 999, al final de todo,
                                 mismo criterio defensivo que tenía el fallback var(...,999) del CSS. --}}
                        {{-- .bottom-sheet-panel: clase común (ver también .variant-picker-sheet)
                                 que "bottomSheetDragHandle" (layouts/app.blade.php) usa para ubicar,
                                 vía closest(), el panel que debe trasladar mientras se arrastra el
                                 handle de acá abajo -- sin acoplar ese Alpine.data al nombre concreto
                                 de cada sheet del sitio. --}}
                        <div class="col-md-8 checkout-payment-info bottom-sheet-panel {{ ! empty($stockIssues) ? 'checkout-payment-col-locked' : '' }}"
                            style="--payment-info-order: {{ $metodoPagoIndex === null ? 999 : ($metodoPagoIndex * 2 + 2) }};"
                            :class="{ 'is-sheet-open': $store.checkoutUI.paymentSheetOpen }">
                            {{-- Handle + botón cerrar: SOLO decorativos/de interacción del bottom
                                     sheet mobile (d-md-none), no tocan nada del contenido real de abajo.
                                     El botón usa .icon-close-btn (mismo que el modal de variant-picker/
                                     auth-modal) para no sumar una clase de botón nueva.

                                     El handle es arrastrable (mouse Y touch, ver "bottomSheetDragHandle"
                                     en layouts/app.blade.php): un arrastre hacia abajo que supere el
                                     umbral cierra el sheet, uno corto rebota de vuelta. x-data va DIRECTO
                                     en este <div>, no en .checkout-payment-info (ver comentario de
                                     bottomSheetDragHandle sobre por qué). El cierre real (qué significa
                                     "cerrar" acá) se resuelve en el listener del evento, no dentro del
                                     Alpine.data compartido. --}}
                            <div class="checkout-payment-sheet-handle d-md-none" x-data="bottomSheetDragHandle" x-init="dragInit()"
                                @mousedown="dragStart($event)" @touchstart="dragStart($event)"
                                @mousemove.window="dragMove($event)" @touchmove.window="dragMove($event)"
                                @mouseup.window="dragEnd()" @touchend.window="dragEnd()" @touchcancel.window="dragEnd()"
                                @bottom-sheet-dismiss="$store.checkoutUI.paymentSheetOpen = false"></div>
                            <button type="button" class="icon-close-btn position-absolute d-md-none" style="top: 0.75rem; right: 0.75rem; z-index: 1;"
                                @click="$store.checkoutUI.paymentSheetOpen = false" aria-label="Cerrar">
                                <x-icon-close aria-hidden="true" />
                            </button>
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
                                {{-- Métodos con QR (Yape/Plin, etc.): QR cuadrado + 3 líneas de datos del titular. --}}
                                <div class="rounded-3 p-3" x-show="((@js($this->configPagoParaJs()))[$store.checkoutUI.pendingMetodoPago] || {}).hasQr">
                                    <div class="d-flex gap-3 align-items-center">
                                        {{-- Mismas clases .qr-wrap/.qr-zoom-btn que el bloque real de abajo, para
                                                 que el tamaño del QR y la posición del botón de ampliar (esquina
                                                 inferior derecha) calcen exacto y no haya salto al cargar. --}}
                                        <div class="qr-wrap">
                                            <div class="skeleton" style="width: 100%; height: 100%; border-radius: 12px;"></div>
                                            <div class="skeleton qr-zoom-btn" style="width: 32px; height: 32px; border-radius: 50%;"></div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="skeleton mb-2" style="height: 10px; width: 35%;"></div>
                                            <div class="skeleton mb-2" style="height: 14px; width: 55%;"></div>
                                            <div class="skeleton" style="height: 12px; width: 85%;"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Métodos sin QR (BCP/BBVA, etc.): título + 3 líneas de datos bancarios
                                         apiladas, mismo padding (py-3) que el bloque real de más abajo. --}}
                                <div class="py-3" x-show="! ((@js($this->configPagoParaJs()))[$store.checkoutUI.pendingMetodoPago] || {}).hasQr">
                                    <div class="skeleton mb-3" style="height: 14px; width: 55%;"></div>
                                    <div class="skeleton mb-2" style="height: 14px; width: 70%;"></div>
                                    <div class="skeleton mb-2" style="height: 14px; width: 60%;"></div>
                                    <div class="skeleton" style="height: 14px; width: 65%;"></div>
                                </div>
                            </div>

                            {{-- Bloque de datos del método activo -- gestionado desde Filament (Ventas
                                     > Métodos de pago, ver App\Models\PaymentMethod). Antes eran 4 ramas
                                     @if/@elseif fijas (Yape/Plin/BCP/BBVA) hardcodeadas acá mismo.
                                     show_phone en false (Yape por defecto, seguridad del titular) oculta el
                                     celular y los botones de copiar/compartir -- solo quedan el QR y el
                                     nombre del titular. --}}
                            {{-- $metodosPagoList->firstWhere(...) en vez de $this->metodoPagoActivo():
                                     mismo resultado (esa función hace exactamente este firstWhere, ver
                                     Checkout.php), reutilizando la lista ya cargada más arriba (ver el
                                     bloque de PHP del inicio de este @if) en vez de otra query idéntica. --}}
                            @php $metodoActivo = $metodosPagoList->firstWhere('code', $metodoPago); @endphp
                            <div wire:loading.remove wire:target="metodoPago">
                                @if($metodoActivo?->has_qr)
                                <div class="rounded-3 p-3">
                                    <div class="d-flex gap-3 align-items-center">
                                        <div class="qr-wrap">
                                            <img src="{{ $metodoActivo->qrImageUrl() }}" alt="QR {{ $metodoActivo->name }}" class="qr-img"
                                                @click="$store.qrLightbox.open = true; $store.qrLightbox.url = '{{ $metodoActivo->qrImageUrl() }}'">
                                            {{-- Superpuesto en la esquina inferior derecha del QR (mismo margen a
                                                     ambos lados vía .qr-zoom-btn); ya no vive en la fila de acciones
                                                     de abajo, esa fila ahora es solo copiar/compartir teléfono. --}}
                                            <button type="button" class="payment-action-btn qr-zoom-btn" aria-label="Ampliar código QR"
                                                @click="$store.qrLightbox.open = true; $store.qrLightbox.url = '{{ $metodoActivo->qrImageUrl() }}'">
                                                <x-icon-expand />
                                            </button>
                                        </div>
                                        <div class="flex-grow-1 text-center">
                                            @if($metodoActivo->titular)
                                            <p class="text-muted small mb-0" style="font-size: 12px;">Titular:</p>
                                            <p class="mb-1 small fw-semibold text-dark" style="font-size: 14px;">{{ $metodoActivo->titular }}</p>
                                            @endif
                                            @if($metodoActivo->show_phone && $metodoActivo->phone)
                                            <p class="mb-2 small fw-semibold text-dark" style="font-size: 14px;">{{ $metodoActivo->phone }}</p>
                                            <div class="d-flex justify-content-center gap-2 mb-2" x-data="{ copied: false }">
                                                <button type="button" class="payment-action-btn" aria-label="Copiar número de teléfono"
                                                    @click="navigator.clipboard.writeText('{{ preg_replace('/\D/', '', $metodoActivo->phone) }}'); copied = true; setTimeout(() => copied = false, 1500)">
                                                    <span class="material-symbols-rounded material-symbols-filled" x-show="copied" x-cloak>check</span>
                                                    <x-icon-copy x-show="!copied" />
                                                </button>
                                                <button type="button" class="payment-action-btn" aria-label="Compartir datos de {{ $metodoActivo->name }}"
                                                    @click="if (navigator.share) { navigator.share({ text: @js($metodoActivo->shareTextEfectivo()) }) }">
                                                    <x-icon-share />
                                                </button>
                                            </div>
                                            @endif
                                            <p class="text-muted small mb-0" style="font-size: 12px;">Escanea el código QR desde tu app {{ $metodoActivo->name }}</p>
                                        </div>
                                    </div>
                                </div>
                                @elseif($metodoActivo)
                                <div class="py-3">
                                    <p class="fw-medium text-dark mb-3" style="font-size: 14px;">Transfiere a nuestra cuenta {{ $metodoActivo->bank_name ?: $metodoActivo->name }}:</p>
                                    <ul class="list-unstyled mb-0 text-muted" style="font-size: 14px;">
                                        @if($metodoActivo->titular)
                                        <li class="mb-2"><strong>Titular:</strong> {{ $metodoActivo->titular }}</li>
                                        @endif
                                        @if($metodoActivo->account_number)
                                        <li class="mb-2"><strong>Cuenta Soles:</strong> {{ $metodoActivo->account_number }}</li>
                                        @endif
                                        @if($metodoActivo->cci)
                                        <li><strong>CCI:</strong> {{ $metodoActivo->cci }}</li>
                                        @endif
                                    </ul>
                                </div>
                                @else
                                {{-- Ya no hay método preseleccionado por defecto (mount() en
                                         Checkout.php arranca $metodoPago en null, pedido explícito) --
                                         este placeholder cubre el hueco mientras el cliente no elige
                                         ninguno todavía. En mobile no se llega a ver en la práctica (el
                                         bottom sheet recién se abre AL elegir, wire:model.live ya deja
                                         $metodoActivo resuelto para ese primer render) -- esto es
                                         principalmente para desktop, donde el panel es visible siempre.
                                         Ícono + microcopy de confianza (en vez de un solo texto plano)
                                         para que el hueco no se sienta frío -- mismo ícono de Material
                                         Symbols ya cargado en el layout (ver "encrypted", coherente con
                                         que acá es justo donde se piden datos de pago/comprobante). --}}
                                <div class="checkout-payment-placeholder d-flex flex-column align-items-center justify-content-center text-center">
                                    <span class="material-symbols-rounded checkout-payment-placeholder-icon" aria-hidden="true">encrypted</span>
                                    <p class="fw-semibold mb-1" style="color: #2b170f; font-size: 15px;">Selecciona un método de pago</p>
                                    <p class="text-muted small mb-0" style="max-width: 260px;">Tus datos están protegidos y encriptados de extremo a extremo.</p>
                                </div>
                                @endif
                            </div>

                            {{-- "Confirma tu operación" (código de verificación + subida de captura)
                                     solo tiene sentido con un método ya elegido -- sin eso no se sabe ni
                                     el largo del código a pedir ni a qué cuenta corresponde la captura.
                                     Mismo criterio que el placeholder de arriba. --}}
                            @if($metodoActivo)
                            {{-- Verificación del pago: código de dígitos y/o captura de pantalla,
                                     según lo que pida el método activo (requires_proof/
                                     verification_code_length en PaymentMethod) -- se guardan junto con
                                     el pedido y viajan como texto dentro del mensaje de WhatsApp del
                                     Step 4 (ver Checkout::procesarPedido). Antes esto era un @if/@elseif
                                     fijo por 'yape'/'bcp'/'bbva' hardcodeado acá mismo. --}}
                            <div class="mt-2 pt-4" style="border-top: 1px solid var(--color-border-subtle);">
                                <h6 class="fw-semibold mb-3" style="color: #2b170f;">Confirma tu operación</h6>

                                @if($metodoActivo?->verification_code_length)
                                <p class="text-muted small mb-2" style="font-size: 14px;">{{ $metodoActivo->verification_instructions ?: 'Para validar tu transferencia y poder enviar tu pedido envíanos el código de verificación.' }}</p>
                                <p class="fw-medium text-dark mb-2">{{ $metodoActivo->verification_code_label ?: 'Código de verificación' }}:</p>
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    @for ($i = 0; $i < $metodoActivo->verification_code_length; $i++)
                                        <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                            wire:model="verificationCode.{{ $i }}"
                                            class="form-control custom-input otp-digit text-center fw-semibold"
                                            style="width: 36px; height: 36px; font-size: 0.9rem;"
                                            @disabled(! empty($stockIssues))
                                            x-on:input="$el.value = $el.value.replace(/[^0-9]/g, '').slice(0, 1); if ($el.value.length === 1 && $el.nextElementSibling && $el.nextElementSibling.classList.contains('otp-digit')) { $el.nextElementSibling.focus(); }"
                                            x-on:keydown="if ($event.key === 'Backspace' && $el.value === '' && $el.previousElementSibling && $el.previousElementSibling.classList.contains('otp-digit')) { $el.previousElementSibling.focus(); }">
                                        @endfor
                                </div>
                                @error('verificationCode') <span class="text-danger small d-block mb-2">{{ $message }}</span> @enderror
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
                                            class="payment-dropzone-input" aria-label="Seleccionar o arrastrar captura de pantalla del pago"
                                            @disabled(! empty($stockIssues))>
                                        <span class="material-symbols-rounded material-symbols-filled payment-dropzone-icon" aria-hidden="true">cloud_upload</span>
                                        <span class="payment-dropzone-text">Arrastra tu captura aquí<br>o haz clic para seleccionarla</span>
                                        @else
                                        <img src="{{ $paymentProof->temporaryUrl() }}" alt="Vista previa de la captura" class="payment-dropzone-preview">
                                        <button type="button" wire:click="$set('paymentProof', null)" class="payment-proof-remove-btn" aria-label="Quitar captura de pantalla" @disabled(! empty($stockIssues))>
                                            <span class="material-symbols-rounded material-symbols-filled">close</span>
                                        </button>
                                        @endif
                                    </div>

                                    <div class="payment-progress-bar" x-show="uploading" style="display: none;">
                                        <div class="payment-progress-bar-fill" :style="`width: ${progress}%`"></div>
                                    </div>
                                    @error('paymentProof') <span class="text-danger small d-block mt-1">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            @endif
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
            {{-- wire:key atado a $stage: Alpine preserva su x-data al hacer morph (mismo
                     motivo que .checkout-timeline en cart-component.blade.php) -- sin esto,
                     al pasar de Entrega a Pago (Checkout::irAPago() -> activarReservaTemporal())
                     el countdown de al lado se quedaría pegado en el valor con el que se montó
                     la primera vez en vez de re-sincronizarse con el valor real del servidor
                     (stockReservationSecondsRemaining()). NOTA: activarReservaTemporal() ya NO
                     reinicia el cronómetro en esa transición (keepExistingExpiry: true en
                     StockService::reserveCart() -- es el MISMO hold de 10 min que arrancó en
                     /carrito, solo se refrescan las filas/cantidades con el punto de venta
                     real) -- este remount sigue siendo útil igual, como resync defensivo contra
                     el server, no porque haya un reset que "recuperar".

                     Este x-data vive acá (junto al título, no junto al acordeón "Productos" como
                     antes) para que "Stock reservado por: mm:ss" quede siempre pegado al lado
                     derecho de "Resumen de compra" -- mismo lugar en los 3 steps (Entrega/Pago
                     acá, y ver cart-component.blade.php para Carro). El hold ya existe desde
                     Carro (ver CartComponent::activarReservaInicial()), así que a diferencia de
                     antes esto NO está limitado a $stage === 'pago' -- se muestra en cualquier
                     stage mientras haya una reserva activa de esta sesión (ver el @if de abajo). --}}
            <div class="d-flex align-items-center justify-content-between mb-4"
                wire:key="resumen-header-{{ $stage }}" x-data="{
                    reservationSeconds: {{ $this->stockReservationSecondsRemaining() }},
                    reservationInterval: null,
                    // mm:ss, nunca negativo -- al llegar a 0 el interval se limpia solo (ver
                    // x-init) y el label se queda fijo en 00:00 en vez de seguir a -1, -2...
                    reservationLabel() {
                        const total = Math.max(0, this.reservationSeconds);
                        const minutos = Math.floor(total / 60).toString().padStart(2, '0');
                        const segundos = (total % 60).toString().padStart(2, '0');
                        return minutos + ':' + segundos;
                    }
                }"
                x-init="reservationInterval = setInterval(() => {
                    if (reservationSeconds > 0) {
                        reservationSeconds--;
                    } else {
                        clearInterval(reservationInterval);
                    }
                }, 1000);"
                {{-- Solo por prolijidad: si Livewire llegara a desmontar este nodo sin pasar
                         por el wire:key (no debería, pero un setInterval huérfano corriendo contra
                         un componente Alpine ya destruido es el tipo de fuga que vale la pena
                         cortar barato). --}}
                x-on:alpine:destroy.window="clearInterval(reservationInterval)">
                <h3 class="fw-semibold mb-0" style="color: #2b170f;">Resumen de compra</h3>

                {{-- Solo si ya existe un hold activo de esta sesión (ver
                         CartComponent::activarReservaInicial()/Checkout::activarReservaTemporal())
                         -- ya no depende de $stage, el hold puede estar activo desde Entrega
                         (llegó así desde Carro) y no solo desde Pago. Sin punto de venta
                         resoluble (instalación sin ninguna sede marcada) no hay reserva que
                         mostrar, por eso el @if en vez de mostrarla siempre. --}}
                @if($this->stockReservationSecondsRemaining() > 0)
                <span class="checkout-reservation-timer" title="El inventario queda apartado por este tiempo mientras completas la compra">
                    <span class="checkout-reservation-timer-label">Stock reservado por:</span>
                    <span class="checkout-reservation-timer-value" x-text="reservationLabel()">{{ sprintf('%02d:%02d', intdiv($this->stockReservationSecondsRemaining(), 60), $this->stockReservationSecondsRemaining() % 60) }}</span>
                </span>
                @endif
            </div>
            <div class="checkout-card p-4">

                {{-- wire:key atado a $stage: mismo motivo que el bloque de arriba -- productosOpen
                         se reinicia a cerrado en el remount de Entrega a Pago, no pasa nada, es su
                         estado inicial normal de todas formas. --}}
                <div class="mb-4" wire:key="productos-accordion-{{ $stage }}" x-data="{
                        {{-- Abierto de entrada cuando hay Alerta Estática (ver $stockIssues más
                                 abajo) -- así el fade-out/odómetro que dispara "Actualizar"
                                 (ver checkoutAnimarAjusteStock() en el <script> del final) ya son
                                 visibles sin que el cliente tenga que abrir el acordeón él mismo. --}}
                        productosOpen: {{ ! empty($stockIssues) ? 'true' : 'false' }},
                    }">
                    <button type="button" @click="productosOpen = !productosOpen" class="d-flex align-items-center justify-content-between w-100 border-0 bg-transparent p-0 text-start">
                        <span class="fw-semibold text-dark text-nowrap">Productos ({{ count($cartItems) }})</span>
                        <span class="d-flex align-items-center gap-2 ms-2">
                            <span class="material-symbols-rounded material-symbols-filled btn-change-selection-icon text-muted" :class="{ 'is-open': productosOpen }">keyboard_arrow_down</span>
                        </span>
                    </button>

                    <div x-show="productosOpen" x-collapse>
                        @foreach($cartItems as $item)
                        {{-- wire:key estable (antes no tenía) + data-checkout-product-row: sin
                                 esto, morphdom podía confundir filas al quitar una del medio de la
                                 lista, y checkoutAnimarAjusteStock() (ver <script> del final) no
                                 tendría un selector confiable para difuminarla ANTES de llamar a
                                 aceptarNuevoTotal(). data-checkout-odometer-qty/-subtotal: el mismo
                                 script los usa para animar la cantidad/precio de un ítem con stock
                                 parcial (ver Checkout::stockIssuesAdjustmentsParaJs()) desde su valor
                                 ACTUAL (el que ya está en pantalla) hasta el valor final ya calculado
                                 en el servidor. --}}
                        <div class="d-flex align-items-center mt-3 pb-3 border-bottom checkout-product-row"
                            wire:key="checkout-producto-{{ $item['cart_key'] }}"
                            data-checkout-product-row="{{ $item['cart_key'] }}">
                            <div style="width: 60px; height: 60px; flex-shrink: 0;">
                                <img src="{{ asset($item['image']) }}" alt="{{ $item['name'] }}" class="rounded w-100 h-100" style="object-fit: cover;">
                            </div>
                            <div class="ms-3 checkout-product-name-col">
                                <x-truncate-tooltip :text="$item['name']" class="mb-0 fw-semibold checkout-product-name" />
                                <small class="text-muted d-block" style="font-size: var(--text-sm);">
                                    @if($item['variant'])
                                    Presentación: {{ $item['variant'] }} &middot; Cant: <span data-checkout-odometer-qty="{{ $item['cart_key'] }}">{{ $item['qty'] }}</span> Und.
                                    @else
                                    Cant: <span data-checkout-odometer-qty="{{ $item['cart_key'] }}">{{ $item['qty'] }}</span> Und.
                                    @endif
                                </small>
                            </div>
                            <span class="text-nowrap ms-2 checkout-product-price">
                                <span class="fw-semibold" data-checkout-odometer-subtotal="{{ $item['cart_key'] }}">S/ {{ number_format($item['price'] * $item['qty'], 2) }}</span>
                                @if($item['original_price'] > $item['price'])
                                <span class="product-card-old-price">S/ {{ number_format($item['original_price'] * $item['qty'], 2) }}</span>
                                @endif
                            </span>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="order-summary-totals">
                    {{-- data-checkout-odometer-subtotal-general / -descuento / -total (acá abajo
                         y en "Total a Pagar" más adelante en este mismo bloque): mismo Efecto de
                         Desvanecimiento + Recálculo Post-Animación que ya tenían la cantidad/
                         precio de CADA fila afectada (ver data-checkout-odometer-qty/-subtotal
                         más arriba), ahora también en los 3 montos GENERALES del resumen -- al
                         hacer clic en "Actualizar" (ver checkoutAnimarAjusteStock() en el
                         <script> del final), estos 3 números también cuentan hacia su valor
                         final EN PARALELO con el resto de la animación, en vez de saltar de
                         golpe recién cuando responde aceptarNuevoTotal().

                         "Subtotal" es la suma SIN descuento (totalProductosOriginal()), no
                         $subtotal (que ya viene con el descuento por producto aplicado) --
                         mismo criterio que /carrito (CartComponent::$originalTotal, ver
                         cart-component.blade.php). El descuento se resta aparte en la línea
                         de abajo, para que el usuario vea de dónde sale el ahorro. --}}
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-medium text-dark" data-checkout-odometer-subtotal-general>S/ {{ number_format($this->totalProductosOriginal(), 2) }}</span>
                    </div>

                    {{-- Suma de los descuentos por producto (precio original vs. precio con
                         descuento de cada ítem -- mismo cálculo que el tachado del acordeón
                         "Productos (N)" de arriba, ver totalProductosOriginal()). En los dos
                         steps (Entrega y Pago) -- este bloque de totales es compartido entre
                         ambos. Distinto del descuento de "Cupón" de más abajo -- ese es
                         aparte, sobre el subtotal ya con estos descuentos aplicados. --}}
                    @if($this->totalProductosOriginal() > $subtotal)
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Descuento</span>
                        <span class="fw-medium text-success" data-checkout-odometer-descuento>-S/ {{ number_format($this->totalProductosOriginal() - $subtotal, 2) }}</span>
                    </div>
                    @endif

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
                        <span class="fw-bold text-dark" data-checkout-odometer-total>S/ {{ number_format($total, 2) }}</span>
                    </div>

                    @if($stage === 'pago')
                    <div wire:key="resumen-pago">
                        <div class="mb-4 pb-4 border-bottom">
                            <label class="fw-semibold text-dark mb-2 d-block">Cupón de descuento</label>
                            @if($appliedCouponCode)
                            <div class="coupon-applied-card">
                                <div class="coupon-applied-icon">
                                    <span class="material-symbols-rounded material-symbols-filled" aria-hidden="true">check</span>
                                </div>
                                <div class="coupon-applied-info">
                                    <span class="coupon-applied-code">{{ $appliedCouponCode }}</span>
                                    <span class="coupon-applied-discount">Ganaste un descuento de {{ $this->cuponDescuentoTexto() }}</span>
                                </div>
                                <button type="button" wire:click="quitarCupon" wire:loading.attr="disabled" wire:target="quitarCupon" class="coupon-applied-remove" aria-label="Quitar cupón">
                                    <x-icon-trash />
                                </button>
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
                                                <span class="material-symbols-rounded material-symbols-filled">close</span>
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

                        {{-- Alerta Estática de problema de stock: toast persistente (sin
                                 auto-cierre ni X mientras $stockIssues no esté vacío) que
                                 dispara Checkout::revalidarStock() (dedupeKey 'stock-issue',
                                 ver App\Livewire\Concerns\Toasts) -- pero con placement:
                                 'inline', así que el contenedor GLOBAL (toast-container.blade.php)
                                 lo ignora a propósito y NO flota arriba del viewport: este aviso
                                 está atado a una acción puntual de esta pantalla ("Finalizar
                                 pedido"), así que tiene que quedar anclado justo sobre ese botón,
                                 no en un lugar aparte que el cliente puede no notar. Reusa
                                 <x-toast-card /> (mismo look que el resto de los toasts) con su
                                 propio x-data local en vez de vivir en el stack flotante.

                                 Su botón "Actualizar" dispara el evento de navegador
                                 "confirmar-nuevo-total-stock" (ver el listener en el <script> del
                                 final de este archivo), que corre exactamente la misma coreografía
                                 de antes: difumina los productos agotados / anima cantidad+precio
                                 de los parciales en el acordeón "Productos (N)" de arriba, y
                                 RECIÉN DESPUÉS llama a aceptarNuevoTotal() (que es quien de verdad
                                 recalcula el total). "Finalizar pedido" (@disabled más abajo) y la
                                 columna de QR/verificación (.checkout-payment-col-locked, ver
                                 arriba) siguen leyendo $stockIssues directo del servidor -- el
                                 bloqueo real nunca depende de que el toast siga visible. --}}
                        <div class="mb-3" x-data="{
                                toast: null,
                                // Mismo mapa que toast-container.blade.php -- ahí lo arma
                                // agregar() antes de apilar el toast; acá el evento de
                                // navegador solo trae los campos que Checkout::revalidarStock()
                                // le pasó a Toasts::toast() (sin 'icon'), así que hay que
                                // resolverlo también en este listener local o el <i> del
                                // chip se queda sin clase -- ícono invisible aunque el resto
                                // del toast se vea bien (el bug real que motivó esto).
                                iconos: {
                                    neutral: 'fa-circle-info',
                                    'neutral-blue': 'fa-bell',
                                    success: 'fa-check-double',
                                    warning: 'fa-triangle-exclamation',
                                    error: 'fa-ban',
                                },
                                ejecutarAccion(toast) {
                                    if (toast.actionEvent) { window.dispatchEvent(new CustomEvent(toast.actionEvent)); }
                                    this.toast = null;
                                },
                                quitar() {
                                    this.toast = null;
                                },
                            }"
                            x-on:toast.window="if ($event.detail.dedupeKey === 'stock-issue') { toast = { ...$event.detail, icon: iconos[$event.detail.variant] || iconos.neutral } }"
                            x-on:dismiss-toast.window="if ($event.detail.dedupeKey === 'stock-issue') { toast = null }">
                            <template x-if="toast">
                                <x-toast-card />
                            </template>
                        </div>

                        {{-- Habilitado solo cuando la verificación del método de pago activo está
                             completa (requires_proof/verification_code_length por método, ver
                             App\Models\PaymentMethod y Checkout::configPagoParaJs()) -- se evalúa con
                             $wire en el cliente (Alpine) para que reaccione al tipear sin esperar un
                             roundtrip al servidor. Antes era un if/else fijo por 'yape'/'plin'/'bcp'/'bbva'
                             hardcodeado acá mismo. @disabled($stockIssues no vacío): respaldo
                             server-side -- mientras quede al menos un producto con problema de
                             stock sin resolver (Eliminar/Ajustar), no se puede reintentar. --}}
                        <button type="button" wire:click="procesarPedido" wire:loading.attr="disabled" wire:target="procesarPedido"
                            x-bind:disabled="(() => {
                                const cfg = (@js($this->configPagoParaJs()))[$wire.metodoPago] || null;
                                if (! cfg) return true;
                                if (cfg.requiresProof && ! $wire.paymentProof) return true;
                                if (cfg.codeLength && $wire.verificationCode.filter(d => d !== '').length < cfg.codeLength) return true;
                                return false;
                            })()"
                            @disabled(! empty($stockIssues))
                            class="btn-step-advance w-100 d-flex justify-content-center align-items-center gap-2 py-3 fw-semibold">
                            <span wire:loading.remove wire:target="procesarPedido">
                                Finalizar pedido
                            </span>
                            <span wire:loading.flex wire:target="procesarPedido" class="align-items-center gap-2">
                                <span class="btn-step-advance-spinner"></span> Generando pedido
                            </span>
                        </button>

                        {{-- Red de seguridad genérica: procesarPedido() valida/atrapa varios
                             casos (nombres/apellidos/correo re-validados como respaldo, método
                             de pago inexistente, stock insuficiente vía InsufficientStockException
                             -- ver addError('cartItems', ...) en Checkout::procesarPedido()) que
                             hasta ahora NO tenían ningún @error() en esta vista: el botón volvía
                             a su estado normal sin ningún indicio visible de qué falló (bug
                             reportado: "se queda en Generando pedido... o vuelve al estado
                             anterior, sin avanzar", consola limpia, sin pedido creado). Este
                             bloque no reemplaza los @error() específicos de arriba (dirección,
                             código, captura, cupón) -- los sigue mostrando la validación
                             `validate()` normal de Livewire -- solo cubre los que no tenían
                             ningún campo visible al que atarse. --}}
                        @if($errors->any())
                        <div class="alert alert-danger mt-3 mb-0 small" role="alert">
                            @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                            @endforeach
                        </div>
                        @endif
                    </div>

                    <p class="text-center text-muted small mt-3 mb-0">
                        Al hacer clic, procesaremos tu compra y abriremos WhatsApp para validar tu pago y envío.
                    </p>
                    @else
                    <div wire:key="resumen-entrega">
                        <button type="button" wire:click="irAPago" wire:loading.attr="disabled" wire:target="irAPago" class="btn-step-advance w-100 d-flex justify-content-center align-items-center gap-2 py-3 fw-semibold">
                            <span wire:loading.remove wire:target="irAPago">Continuar</span>
                            <span wire:loading.flex wire:target="irAPago" class="align-items-center gap-2">
                                <span class="btn-step-advance-spinner"></span> Validando
                            </span>
                        </button>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endif

{{-- @script/@endscript (Livewire 3), NO un <script> plano: este componente puede
     montarse de dos formas MUY distintas -- (a) /checkout como página completa,
     donde un <script> normal se ejecuta igual que cualquier otro porque el
     navegador lo parsea junto con el resto del HTML inicial; (b) anidado dentro
     de CartComponent (/carrito, ver cart-component.blade.php), donde <livewire:checkout>
     recién aparece en el DOM cuando CartComponent::irAlCheckout() avanza el
     timeline a Step 2 -- SIN recarga de página, insertado por el morph de
     Livewire. Un <script> plano insertado así (igual que innerHTML) NUNCA
     lo ejecuta el navegador -- es una limitación real del DOM, no de Livewire.
     Bug real encontrado así: window.checkoutAnimarAjusteStock() (más abajo)
     quedaba undefined en el flujo (b) -- el ÚNICO que usa un cliente real
     (nadie entra escribiendo /checkout a mano) -- así que el @click de
     "Actualizar" tiraba un TypeError en su primera línea y NINGUNA
     de las siguientes corría (ni el fade-out, ni el $wire.aceptarNuevoTotal()
     que de verdad recalcula el total): a los ojos de cualquiera que probara
     el flujo real, el botón "no hacía nada". @script sí corre en AMBOS casos
     -- Livewire lo engancha a su propio ciclo de vida de montaje del
     componente, no al parseo inicial del navegador. --}}
@script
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

    // Al elegir una dirección del listado ("Elegir otra dirección"), el panel se
    // colapsa (showAddressSwitcher vuelve a false) y el card de "Información de
    // entrega" encoge de golpe -- sin esto, si el usuario había scrolleado hasta
    // el fondo de la grilla de direcciones, el scroll se queda donde estaba y
    // termina mirando contenido que ya no corresponde (o espacio vacío) en vez
    // de volver a ver el resumen de la dirección elegida.
    //
    // irArriba() setea documentElement.scrollTop Y body.scrollTop (no solo
    // window.scrollTo) porque distintos navegadores/doctypes leen el scroll de
    // la página de uno u otro -- fijar los dos es lo que de verdad garantiza
    // llegar a 0 en todos, en vez de quedarse a mitad de camino.
    //
    // El doble requestAnimationFrame espera a que termine el morph de Livewire,
    // pero recalcularEntregaDesdeDireccion() puede seguir empujando el layout un
    // instante más (costo de envío, opciones de entrega) -- el setTimeout de
    // refuerzo vuelve a aplicar el scroll después de ese reflow tardío, que es
    // justo lo que hacía que el scroll subiera pero no llegara a la posición 0.
    window.addEventListener('address-selected', () => {
        const irArriba = () => {
            document.documentElement.scrollTop = 0;
            document.body.scrollTop = 0;
            window.scrollTo(0, 0);
        };

        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                irArriba();
                setTimeout(irArriba, 60);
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

    // Alertas Estáticas de stock: el "Actualizar" ahora es el botón de
    // acción del toast global persistente (ver Checkout::revalidarStock(),
    // dedupeKey 'stock-issue', y App\Livewire\Concerns\Toasts) -- toast-container.blade.php
    // (genérico, sin nada específico de checkout) se limita a reenviar el clic
    // como el evento de navegador "confirmar-nuevo-total-stock". Este listener
    // es quien de verdad sabe qué hacer con eso.
    //
    // $wire.prepararAceptarNuevoTotal() revalida el stock EN VIVO en el
    // servidor (no un valor de Blade embebido en un atributo, ni el
    // $stockIssues que ya traía el toast) ANTES de devolver qué animar --
    // bug real confirmado sin esto: el toast puede llevar un buen rato en
    // pantalla (es persistente, no hay polling), así que si el problema se
    // resolvió solo (alguien restockeó) mientras el cliente lo miraba, el
    // flujo viejo igual animaba el fade-out y terminaba sacando el producto
    // del carrito -- con stock de sobra ya disponible. Ahora, si ya no queda
    // ningún problema, outOfStockKeys/adjustments vuelven vacíos (el toast
    // ya se cerró solo del lado del servidor) y este listener no anima ni
    // llama a aceptarNuevoTotal() -- no hay nada que aceptar.
    //
    // Fase 1 (gris, ver .checkout-product-row-graying) + Fase 2 (desvanece +
    // colapsa alto, ver .checkout-product-row-collapsing) de cada fila 'out' --
    // ambas en ms, deben coincidir con las transition-duration de esas 2
    // clases en style.css. GRIS_MS: tiempo que la fila se ve apagada ANTES de
    // empezar a desaparecer, para que "esto ya no va a estar" realmente se
    // perciba como su propio paso, no un parpadeo dentro del fade. Con solo
    // ítems 'partial' (sin ningún 'out'), no hay nada que colapsar -- se
    // conserva el delay corto de antes (duración del odómetro + margen).
    const CHECKOUT_GRIS_MS = 350;
    const CHECKOUT_COLAPSO_MS = 400;
    const CHECKOUT_ODOMETRO_MS = 520;

    window.addEventListener('confirmar-nuevo-total-stock', async () => {
        const { outOfStockKeys, adjustments, totales } = await $wire.prepararAceptarNuevoTotal();

        if (outOfStockKeys.length === 0 && Object.keys(adjustments).length === 0) {
            return;
        }

        window.checkoutAnimarAjusteStock(outOfStockKeys, adjustments, totales);

        // Recién cuando la animación completa (gris + colapso, o solo el
        // odómetro si no hay ningún 'out') termina de verse, se llama al
        // método que de verdad quita/ajusta los items y recalcula el total
        // ("Recálculo Post-Animación", nunca antes).
        const delay = outOfStockKeys.length > 0
            ? (CHECKOUT_GRIS_MS + CHECKOUT_COLAPSO_MS)
            : CHECKOUT_ODOMETRO_MS;
        setTimeout(() => $wire.aceptarNuevoTotal(), delay);
    });

    // document.querySelector con los data-* de cada fila del acordeón
    // "Productos (N)" (ver el bucle de arriba) alcanza para encontrarlas sin
    // necesitar ningún x-data compartido con el toast que dispara esto.
    // Apaga+colapsa ('out') / anima cantidad+precio ('partial') EN PARALELO --
    // y ahora también Subtotal/Descuento/Total a Pagar GENERALES (ver
    // "totales", devuelto por Checkout::stockIssuesTotalesParaJs()) con el
    // mismo odómetro, EN PARALELO con todo lo anterior -- misma duración que
    // la fase que esté corriendo (duracionGeneral), para que los 3 montos
    // generales terminen de contar justo cuando termina de verse el
    // fade-out/colapso o el odómetro por fila, nunca antes ni después.
    window.checkoutAnimarAjusteStock = function(outOfStockKeys, adjustments, totales) {
        const duracionGeneral = outOfStockKeys.length > 0
            ? (CHECKOUT_GRIS_MS + CHECKOUT_COLAPSO_MS)
            : CHECKOUT_ODOMETRO_MS;

        outOfStockKeys.forEach((cartKey) => {
            const fila = document.querySelector(`[data-checkout-product-row="${cartKey}"]`);
            if (!fila) return;

            // Fase 1: gris (foto en escala de grises, nombre/precio a media
            // opacidad) -- la fila sigue ocupando su espacio normal.
            fila.classList.add('checkout-product-row-graying');

            setTimeout(() => {
                // Fase 2: fija el alto ACTUAL en px (max-height: none no se
                // puede animar) antes de pedirle al navegador que colapse a 0
                // -- sin fijarlo primero, no hay "desde" del que partir y la
                // transición de max-height no se ve. El reflow forzado
                // (fila.offsetHeight) entre poner el px fijo y agregar la
                // clase que lo lleva a 0 es necesario para que el navegador
                // registre ese valor intermedio como su propio frame, no
                // colapse los dos cambios en uno solo (sin transición visible).
                fila.style.maxHeight = fila.offsetHeight + 'px';
                fila.offsetHeight;
                requestAnimationFrame(() => fila.classList.add('checkout-product-row-collapsing'));
            }, CHECKOUT_GRIS_MS);
        });

        Object.keys(adjustments).forEach((cartKey) => {
            const destino = adjustments[cartKey];
            const qtyEl = document.querySelector(`[data-checkout-odometer-qty="${cartKey}"]`);
            const subtotalEl = document.querySelector(`[data-checkout-odometer-subtotal="${cartKey}"]`);

            if (qtyEl) {
                const desde = parseInt(qtyEl.textContent, 10) || 0;
                animarNumeroCheckout(qtyEl, desde, destino.qty, false);
            }

            if (subtotalEl) {
                const desde = parseFloat(subtotalEl.textContent.replace(/[^\d.]/g, '')) || 0;
                animarNumeroCheckout(subtotalEl, desde, destino.subtotal, true);
            }
        });

        if (totales) {
            const subtotalGeneralEl = document.querySelector('[data-checkout-odometer-subtotal-general]');
            const descuentoEl = document.querySelector('[data-checkout-odometer-descuento]');
            const totalEl = document.querySelector('[data-checkout-odometer-total]');

            if (subtotalGeneralEl) {
                const desde = parseFloat(subtotalGeneralEl.textContent.replace(/[^\d.]/g, '')) || 0;
                animarNumeroCheckout(subtotalGeneralEl, desde, totales.subtotal, true, duracionGeneral);
            }

            // La fila "Descuento" solo existe en el DOM mientras haya algún
            // producto con descuento -- si el único con descuento era justo
            // el que se está quitando, este elemento simplemente no aparece
            // (condicional del lado de Blade, ver el bloque de arriba en este
            // mismo archivo) y no hay nada que animar acá; la fila desaparece
            // sola en el morph posterior, sin salto raro porque ya mostraba
            // "S/ 0.00".
            if (descuentoEl) {
                const desde = parseFloat(descuentoEl.textContent.replace(/[^\d.]/g, '')) || 0;
                animarNumeroCheckout(descuentoEl, desde, totales.descuento, true, duracionGeneral, '-S/ ');
            }

            if (totalEl) {
                const desde = parseFloat(totalEl.textContent.replace(/[^\d.]/g, '')) || 0;
                animarNumeroCheckout(totalEl, desde, totales.total, true, duracionGeneral);
            }
        }
    };

    // "Odómetro": interpola el número mostrado entre "desde" y "hasta" cuadro
    // a cuadro (requestAnimationFrame, no CSS) -- necesario porque lo que
    // cambia es el TEXTO de un número (cantidad/precio), no una propiedad
    // animable por CSS como opacity/transform. easeOutCubic (arranca rápido,
    // desacelera) se siente menos mecánico que una interpolación lineal para
    // un conteo tan corto. duracion parametrizada (antes fija en 500ms) --
    // los 3 montos generales (Subtotal/Descuento/Total a Pagar) necesitan
    // poder correr más largo (750ms) para terminar junto con el fade-out +
    // colapso de una fila 'out', en vez de quedar siempre pegados a la
    // duración corta del odómetro por fila. prefijo (default 'S/ ') para
    // "Descuento", que se muestra con un signo menos propio ('-S/ ').
    function animarNumeroCheckout(el, desde, hasta, esMoneda, duracion = 500, prefijo = 'S/ ') {
        const inicio = performance.now();

        function cuadro(ahora) {
            const t = Math.min(1, (ahora - inicio) / duracion);
            const progreso = 1 - Math.pow(1 - t, 3);
            const valor = desde + (hasta - desde) * progreso;

            el.textContent = esMoneda ?
                (prefijo + valor.toFixed(2)) :
                Math.round(valor).toString();

            if (t < 1) requestAnimationFrame(cuadro);
        }

        requestAnimationFrame(cuadro);
    }
</script>
@endscript
</div>