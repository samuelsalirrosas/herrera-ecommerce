<div
    x-data="{ show: @js($show), view: @js($view), googleLoading: false }"
    x-on:open-login-modal.window="
        view = 'login'; show = true;
        if ($event.detail && $event.detail.intended) { $wire.intendedUrl = $event.detail.intended }
    "
    x-on:open-register-modal.window="
        view = 'register'; show = true;
        if ($event.detail && $event.detail.intended) { $wire.intendedUrl = $event.detail.intended }
    "
    x-on:open-onboarding-modal.window="
        view = 'onboarding'; show = true;
        if ($event.detail) {
            if ($event.detail.intended) { $wire.intendedUrl = $event.detail.intended }
            if ($event.detail.nombres !== undefined) {
                $wire.obNombres = $event.detail.nombres;
                $wire.obApellidos = $event.detail.apellidos;
                $wire.obCelular = $event.detail.celular;
                $wire.obPhoneCountryCode = $event.detail.phoneCountryCode || '+51';
                $wire.obFechaNacimiento = $event.detail.fechaNacimiento;
            }
        }
    "
    x-on:google-login-success.window="googleLoading = true"
    x-on:close-auth-modal.window="show = false; googleLoading = false; $wire.resetModalState()"
    x-on:switch-onboarding-view.window="view = 'onboarding'; show = true; googleLoading = false"
    x-on:force-modal-open.window="show = true; googleLoading = false"
    x-on:keydown.escape.window="if (show && view !== 'onboarding') { show = false; $wire.resetModalState() }">
    {{-- Este <style> DEBE vivir DENTRO del div raíz (no antes) -- Livewire toma el primer
         elemento de nivel superior de la vista como el elemento del componente (el que lleva
         wire:id). Si el <style> quedara antes del <div x-data>, Livewire le pondría wire:id
         a ese <style> en vez de a este div, y $wire dejaría de resolver desde cualquier
         listener x-on:*.window de acá adentro (closestComponent() sube por los ANCESTROS,
         y el <style> sería hermano, no ancestro, del contenido del modal). Bug real
         confirmado así: "Could not find Livewire component in DOM tree" al leer $wire desde
         switch-onboarding-view.window. --}}
    <style>
        /* Alpine's x-show restaura el display quitando la propiedad inline (no la vuelve a poner
           en "flex"), así que el flex de centrado tiene que vivir en una clase, no en el style="". */
        .auth-modal-overlay {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* .icon-back-btn / .icon-close-btn (tamaño, color, hover circular) viven en
           public/css/style.css -- son compartidas por TODOS los modales del sitio
           (auth-modal, quick-view de producto, selector de variantes, detalle de
           reclamo), no solo este, para que sea literalmente el mismo estilo en vez de
           4 copias que puedan divergir con el tiempo. */

        /* 8px en vez del pill del sitio (public/css/style.css: ".btn" usa 20px, y
           ".btn.btn-secondary" 9999px vía --btn-md-radius) -- a propósito NO se toca esa
           regla global (la usan botones de todo el sitio, ej. "Comprar"/"Ver Catálogo" en
           el home, que deben seguir en pill), se sobreescribe solo DENTRO del modal.
           Incluye también el botón de Google (clase ".btn" sin ".btn-secondary", 20px de
           radius default -- visualmente también se ve pill dado el alto del botón): dejar
           un botón en pill junto a otros ya cuadrados en el mismo modal se vería
           inconsistente, aunque no se pidió explícitamente para ese botón. */
        .auth-modal-overlay .btn {
            border-radius: 8px;
        }

        /* Transición entre vistas (login/registro/onboarding) -- SOLO en el enter (fade +
           slide sutil), sin transición en el leave (queda instantáneo, el default de
           x-show cuando no se declara x-transition:leave). A propósito: las 3 vistas
           tienen alturas muy distintas (login es corta; registro, con 7 campos, es mucho
           más alta) -- si el leave TAMBIÉN animara, ambas vistas coexistirían visibles un
           instante (crossfade) y el modal "saltaría" de alto de forma notoria. Con el
           leave instantáneo, la vista vieja desaparece en el mismo tick en que empieza a
           mostrarse la nueva, así que nunca están las dos a la vez -- el contenedor toma
           el alto de la vista nueva de inmediato, y es ESE contenido el que hace
           fade/slide hacia adentro. */
        .auth-view-enter-active {
            transition: opacity .2s ease, transform .2s ease;
        }

        .auth-view-enter-start {
            opacity: 0;
            transform: translateY(6px);
        }

        .auth-view-enter-end {
            opacity: 1;
            transform: translateY(0);
        }

        /* Floating label estilo "outlined con notch" (Material) -- YA NO es el
           ".form-floating" nativo de Bootstrap: los 3 wrappers que usan esta clase
           (floating-input.blade.php, el <select> de Tipo Doc. acá abajo, y el
           número de celular en phone-field.blade.php) NO llevan la clase
           ".form-floating" -- a propósito, se quitó justamente porque Bootstrap
           define ahí selectores más específicos que los de acá (ej.
           ".form-floating>.form-control:focus~label", 3 clases de specificity)
           que pisaban esta regla (solo 2) y dejaban el label mal posicionado o sin
           reaccionar al foco. Con ".form-floating" afuera, el input mantiene un
           border completo (los 4 lados, ver convención del proyecto) siempre
           visible, y el label es position:absolute sobre esa línea, con el mismo
           fondo del modal detrás para "cortarla". El disparador de "arriba/chico"
           combina 3 cosas (cualquiera alcanza):
             1. ":focus-within" -- foco, sin importar el tipo de input, AUNQUE esté
                vacío (ej. al hacer clic en un campo en blanco).
             2. ":not(:placeholder-shown)" -- ya tiene contenido, funciona sin JS en
                text/email/tel/password (todos llevan placeholder=" " o un ejemplo).
             3. ".has-value" -- respaldo con Alpine para type="date" y el <select>,
                que no soportan ":placeholder-shown" (confirmado en el navegador).
           ".auth-modal-floating" es el wrapper del componente floating-input Y del
           select de Tipo Doc. Y del número de celular dentro del componente
           phone-field -- los 9 campos del formulario de registro comparten
           exactamente este estilo. */
        .auth-modal-floating {
            position: relative;
        }

        .auth-modal-floating .form-control,
        .auth-modal-floating .form-select {
            height: 52px;
            padding: 0 2.25rem 0 .9rem;
            border: 1.5px solid #ced4da;
            /* 10px, no el .25rem default de Bootstrap -- mismo radius real que ya
               usa ".form-control" en todo el sitio (public/css/style.css), ver
               comentario más abajo en ".auth-modal-phone-group". */
            border-radius: 10px;
            font-size: .95rem;
            background-color: var(--color-modal-bg);
            transition: border-color .15s ease;
        }

        .auth-modal-floating .form-control:focus,
        .auth-modal-floating .form-select:focus {
            border-color: var(--color-primary);
            box-shadow: none;
            outline: none;
        }

        /* Ya no usamos ".form-floating" de Bootstrap (ver más abajo el porqué), así
           que esto reemplaza su regla ".form-floating>.form-control::placeholder"
           -- sin ella, el placeholder real del número de celular (un número de
           ejemplo, ej. "987654321", ver phone-field.blade.php) se vería como texto
           encima/detrás del label centrado cuando el campo está vacío y sin foco. */
        .auth-modal-floating .form-control::placeholder {
            color: transparent;
        }

        /* type="date" NO respeta el atributo placeholder -- el navegador dibuja
           su propio formato interno ("dd/mm/aaaa" o similar, según el idioma)
           SIEMPRE que está vacío, sin importar lo de arriba, y eso se solapaba
           con el label centrado en reposo. Se apaga con color:transparent
           mientras esté vacío y sin foco; ":focus" lo devuelve a la vista para
           que el usuario vea lo que va tecleando, y ".has-value" para cuando ya
           quedó una fecha elegida y el campo perdió el foco. */
        .auth-modal-floating input[type="date"] {
            color: transparent;
        }

        .auth-modal-floating input[type="date"]:focus,
        .auth-modal-floating.has-value input[type="date"] {
            color: inherit;
        }

        .auth-modal-floating label {
            position: absolute;
            left: .9rem;
            /* 26px, NO 50% -- "top:50%" se calcula contra el alto TOTAL del
               wrapper (".auth-modal-floating"), que ya no es solo el input: abajo
               también vive ".auth-modal-error-slot" (reservado siempre, con o sin
               mensaje). Con 50% el label quedaba centrado respecto a ese alto
               combinado (input + slot de error), no respecto al input, y se veía
               pegado hacia el borde inferior del input en reposo. 26px = mitad
               exacta de los 52px de alto del input/select -- centra el label
               contra el input solo, sin importar cuánto mida el slot de abajo. */
            top: 26px;
            transform: translateY(-50%);
            font-size: .95rem;
            color: #6c757d;
            pointer-events: none;
            background: transparent;
            padding: 0;
            margin: 0;
            max-width: calc(100% - 2.5rem);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: top .15s ease, left .15s ease, transform .15s ease, font-size .15s ease, color .15s ease, padding .15s ease;
        }

        /* ":not(:placeholder-shown)" SOLO se agrega para inputs de texto normales
           (":not([type=date])" los excluye a propósito) -- confirmado en el
           navegador que tanto type="date" como el select jamás matchean
           ":placeholder-shown" (no soportan el concepto), así que
           ":not(:placeholder-shown)" es SIEMPRE verdadero para ambos, y el label
           quedaba arriba/chico todo el tiempo, ignorando foco y valor real. Por
           eso date y select dependen 100% de ".has-value" (para el valor
           elegido) y ":focus-within" (para el foco) -- los mismos 2 triggers que
           ya cubren a los demás inputs, sin un tercero redundante/roto para ellos. */
        .auth-modal-floating:focus-within label,
        .auth-modal-floating .form-control:not([type="date"]):not(:placeholder-shown) ~ label,
        .auth-modal-floating.has-value label {
            top: 0;
            /* .5rem, más a la izquierda que el .9rem de reposo -- para que el
               notch quede pegado cerca del borde izquierdo del input, no a la
               misma distancia que el texto centrado de abajo. */
            left: 0.01rem;
            transform: translateY(-50%) scale(.82);
            padding: 0 5px;
            background: var(--color-modal-bg);
            color: var(--color-primary);
        }

        /* Borde + label en rojo -- SOLO cuando "touched" ya está activo (ver
           floating-input.blade.php/phone-field.blade.php), nunca mientras el
           usuario sigue escribiendo. */
        .auth-modal-floating.is-invalid .form-control,
        .auth-modal-floating.is-invalid .form-select {
            border-color: #dc3545;
        }

        .auth-modal-floating.is-invalid:focus-within label,
        .auth-modal-floating.is-invalid .form-control:not([type="date"]):not(:placeholder-shown) ~ label,
        .auth-modal-floating.is-invalid.has-value label {
            color: #dc3545;
        }

        /* ".auth-modal-error-slot" (el div que envuelve el x-if y la directiva
           de error del servidor de cada campo) ya NO tiene estilos propios a
           propósito -- antes reservaba un min-height fijo siempre, con o sin
           mensaje, para que los campos de
           abajo no saltaran de posición. Ahora se pidió lo contrario: sin
           mensaje, el slot debe colapsar a 0 de alto (no dejar hueco vacío), y
           con mensaje, empujar hacia abajo a los campos siguientes como
           cualquier contenido normal del documento. El espaciado/padding vive
           en ".auth-modal-error" en su lugar (el span real, que solo existe en
           el DOM cuando hay mensaje que mostrar). */

        .auth-modal-error {
            display: block;
            margin-top: .25rem;
            padding: 0 .1rem;
            /* Una sola línea SIEMPRE -- si un mensaje no entra, se corta con "…"
               en vez de partirse en 2 líneas (ver lang/es|en/auth.php: los
               mensajes de este modal están redactados cortos a propósito para
               minimizar cuándo pasa esto). */
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
            font-size: .72rem;
            line-height: 1.2;
            color: #dc3545;
        }

        /* Ícono circular rojo antes del texto del error -- una "!" blanca adentro
           en vez de un punto liso, para que se lea más claramente como alerta.
           "inline-block" explícito (NO el default "inline" de un <span>) --
           antes vivía dentro de un ".auth-modal-error" con "display:inline-flex",
           que blockifica automáticamente a sus hijos y por eso el width/height de
           acá sí aplicaban; con ".auth-modal-error" ahora en "display:block" (ver
           arriba, necesario para que "text-overflow:ellipsis" funcione) ya no hay
           flex-item que lo blockifique gratis, así que hay que declararlo. */
        .auth-modal-error-dot {
            display: inline-block;
            vertical-align: middle;
            margin-top: -2px;
            margin-right: 6px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #dc3545;
            color: #fff;
            font-size: 9px;
            font-weight: 700;
            line-height: 14px;
            text-align: center;
        }

        .auth-modal-error-dot::before {
            content: "!";
        }

        .auth-modal-body {
            padding: .5rem 2.5rem 1rem;
            /* Reserva SIEMPRE el ancho de la scrollbar (esté o no presente) --
               ".auth-modal-body" es el único elemento que de verdad scrollea
               (overflow-y:auto, ver el div más abajo); sin esto, el contenido
               interno (inputs, labels) ganaba ~15px de ancho útil en vistas
               cortas sin scroll (login) y los perdía en vistas largas con
               scroll (registro), haciendo que todo se viera correrse/angostarse
               al cambiar de vista. Soportado en navegadores modernos (Chrome,
               Firefox, Edge); en un navegador viejo sin soporte simplemente no
               reserva nada, igual que antes de este cambio -- no rompe nada. */
            scrollbar-gutter: stable;
        }

        /* Ancho FIJO ("width", NO "max-width") -- con max-width, el ancho real
           del modal terminaba dependiendo de sí mismo tener o no espacio de
           sobra, y el usuario lo notaba "saltar"/angostarse al aparecer el
           scroll vertical en la vista de registro (la más alta). Con un ancho
           fijo, el modal SIEMPRE mide exactamente esto, sin importar cuánto
           contenido tenga adentro -- min(…, 92vw) es el único límite real, para
           no desbordar en pantallas angostas (92vw ≈ el ancho disponible real
           dentro del padding de 1rem por lado de ".auth-modal-overlay").
           440px es el ancho angosto "de siempre" (login, onboarding); solo la
           vista de registro (7 campos + selector de país) usa el ancho generoso
           de 600px -- por eso vive en una clase condicional sobre el contenedor
           raíz (ver :class más abajo, atado a "view === 'register'"), no en el
           style="" fijo del contenedor, que aplicaría por igual a las 3 vistas
           que comparten ese mismo div. El style="" inline de ese div YA NO trae
           "width: 100%" -- competía con esta regla (un width inline siempre le
           gana a cualquier regla de clase) y la dejaba sin efecto. */
        .auth-modal-dialog {
            width: min(440px, 92vw);
            transition: width .2s ease;
        }

        .auth-modal-dialog.auth-modal-wide {
            width: min(600px, 92vw);
        }

        /* En mobile el modal ya usa el 100% del viewport (max-width:560px no alcanza
           a "abrir" nada ahí, el techo real es la pantalla) -- las columnas col-6 de
           un par como Fecha de nacimiento/Correo electrónico quedan angostas sin
           importar el max-width del modal. Los 2.5rem de padding horizontal del body
           (pensados para el modal ancho de desktop) le sacan ~5rem de ancho útil a
           esas columnas -- se achican a 1rem en mobile, y de paso se reduce un poco
           la letra del label (sin tocar el grid col-6/col-12) para las más largas. */
        @media (max-width: 575.98px) {
            .auth-modal-body {
                padding-left: .75rem;
                padding-right: .75rem;
            }

            .auth-modal-floating label {
                font-size: .8rem;
            }

            .auth-modal-floating:focus-within label,
            .auth-modal-floating .form-control:not([type="date"]):not(:placeholder-shown) ~ label,
            .auth-modal-floating.has-value label {
                font-size: .68rem;
            }

            /* Achica el gutter entre col-6 (Bootstrap variable, no la clase gx-3 en
               sí -- el grid col-6/col-12 sigue intacto) para devolverle unos px más
               de ancho útil a cada columna en mobile. */
            .auth-modal-body .row {
                --bs-gutter-x: .5rem;
            }
        }

        .auth-modal-floating .btn-clear-field {
            position: absolute;
            right: .4rem;
            /* 26px, mismo motivo que ".auth-modal-floating label" más arriba --
               centrado contra el input (52px), no contra el wrapper completo
               (que incluye el slot de error reservado abajo). */
            top: 26px;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #adb5bd;
            font-size: 1.3rem;
            line-height: 1;
            padding: .25rem .4rem;
            cursor: pointer;
            z-index: 4;
        }

        .auth-modal-floating .btn-clear-field:hover {
            color: #6c757d;
        }

        /* Estilos del <select> nativo de "Tipo Doc." con la paleta del proyecto --
           "color-scheme" ayuda a que el navegador dibuje el listado nativo de
           opciones (menú desplegable del sistema) en modo claro consistente con el
           resto del modal. OJO: la lista de <option> abierta la pinta el SO/navegador
           (no es parte del layout de la página), así que "background"/"color" en
           <option> solo lo respetan de forma confiable Firefox y navegadores
           basados en Chromium en Windows -- no hay forma 100% cross-browser de
           re-skinear ese menú sin reemplazar el <select> por un widget custom (como
           el picker de país del componente phone-field). Para 3 opciones fijas
           (DNI/RUC/Pasaporte) no se justifica ese costo -- se deja constancia acá
           por si en el futuro se decide construirlo. */
        .auth-modal-floating select.form-select {
            color-scheme: light;
            cursor: pointer;
        }

        .auth-modal-floating select.form-select option {
            background-color: #fff;
            color: #2b170f;
        }

        .auth-modal-floating select.form-select option:checked {
            background-color: var(--color-primary);
            color: #fff;
        }

        /* Grupo "código de país + celular": el picker (ver components/phone-field.blade.php)
           y el input se pintan pegados, con las esquinas EXTERIORES redondeadas igual que
           el resto de inputs del modal y sin radius en la costura interior donde se tocan.
           10px, NO el .25rem por default de Bootstrap: public/css/style.css pisa
           ".form-control" con "border-radius: 10px" (y "height: 50px") para todo el sitio,
           así que ese es el radius real que hay que igualar acá -- confirmado inspeccionando
           el estilo computado del input en el navegador, no asumido de la hoja de Bootstrap. */
        /* "flex-start", NO "stretch" -- con "stretch" el picker de país se
           estiraba para igualar el alto TOTAL de ".auth-modal-phone-number-wrap"
           (el input de 52px + su ".auth-modal-error-slot" reservado abajo, ~74px
           en total), quedando más alto que el input y desalineado. Con
           "flex-start" ambos arrancan en el mismo y=0 de la fila, y el picker
           mide exactamente lo que mide su botón trigger (52px, ver
           ".auth-modal-country-trigger" abajo) -- igual que el input al lado. */
        .auth-modal-phone-group {
            display: flex;
            align-items: flex-start;
        }

        .auth-modal-phone-group .form-control {
            border-radius: 0 10px 10px 0;
        }

        /* El input de celular ahora es un ".form-floating" (mismo floating label que
           nombres/apellidos/fecha) anidado DENTRO del flex row país+número -- sin esto
           el wrapper ".form-floating" no crece para ocupar el espacio restante como sí
           lo hacía el <input> plano por su ancho intrínseco (probado: el número quedaba
           angosto, cortado, sin este flex-grow). */
        .auth-modal-phone-number-wrap {
            flex: 1 1 auto;
            min-width: 0;
        }

        .auth-modal-country-picker {
            flex: 0 0 auto;
        }

        .auth-modal-country-trigger {
            display: flex;
            align-items: center;
            gap: 5px;
            /* 52px fijo, NO "100%" -- ver comentario en ".auth-modal-phone-group"
               (con "stretch" heredaba el alto del wrapper completo, no del
               input). Mismo alto exacto que el input de Celular al lado. */
            height: 52px;
            padding: .375rem .5rem;
            background-color: var(--color-modal-bg);
            border: 1.5px solid #ced4da;
            border-right: none;
            border-radius: 10px 0 0 10px;
            font-size: .85rem;
            color: #2b170f;
            cursor: pointer;
        }

        .auth-modal-country-trigger .fi {
            font-size: 1.1rem;
            border-radius: 2px;
        }

        .auth-modal-country-trigger-caret {
            font-size: .6rem;
            color: #6c757d;
        }

        /* position: fixed (NO absolute) a propósito -- el modal tiene
           overflow-y:auto/overflow:hidden en varios ancestros, y un elemento
           absolutamente posicionado sigue contando para el scrollHeight de esos
           ancestros aunque esté "fuera del flujo" (así fue como el listado de
           190 países terminó empujando el modal entero antes de este cambio).
           position:fixed lo saca de ese cálculo -- se posiciona respecto al
           viewport, calculado en JS (ver phone-field.js: position()) a partir
           del trigger, y no de un ancestro con overflow. No se usa x-teleport
           porque eso movería el nodo fuera del árbol del componente Livewire y
           $wire dejaría de resolver en los botones de opción (mismo problema ya
           documentado arriba para el <style> del modal). */
        .auth-modal-country-dropdown {
            position: fixed;
            z-index: 1070;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: .5rem;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .15);
            padding: .25rem;
        }

        .auth-modal-country-search-wrap {
            position: relative;
            padding: .25rem .25rem .375rem;
            border-bottom: 1px solid #eee;
            margin-bottom: .25rem;
        }

        .auth-modal-country-search-icon {
            position: absolute;
            left: .75rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: .75rem;
            color: #6c757d;
            pointer-events: none;
        }

        .auth-modal-country-search {
            width: 100%;
            padding: .4rem .5rem .4rem 1.75rem;
            border: 1px solid #ced4da;
            border-radius: .35rem;
            font-size: .8rem;
        }

        .auth-modal-country-search:focus {
            outline: none;
            border-color: #3b5d50;
        }

        /* Alto fijo a 3 opciones visibles (medido en el navegador: cada fila
           mide 40px con su padding) -- el resto scrollea DENTRO de este
           contenedor, no del modal. */
        .auth-modal-country-options {
            max-height: 120px;
            overflow-y: auto;
        }

        .auth-modal-country-option {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            padding: 6px 8px;
            border: none;
            background: none;
            text-align: left;
            font-size: .85rem;
            border-radius: .35rem;
            cursor: pointer;
        }

        .auth-modal-country-option:hover {
            background-color: #f4f1ea;
        }

        .auth-modal-country-option .fi {
            flex: 0 0 auto;
            font-size: 1.1rem;
            border-radius: 2px;
        }

        .auth-modal-country-option-name {
            flex: 1 1 auto;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .auth-modal-country-option-dial {
            flex: 0 0 auto;
            font-size: .78rem;
        }

        .auth-modal-inline-alert {
            min-height: 28px;
            padding: 8px 12px;
            font-size: .75rem;
            line-height: 1.2;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-modal-google-loading {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, .9);
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-xl);
        }
    </style>
    {{-- El backdrop solo cierra el modal si NO estamos en onboarding -- una vez que el
         usuario llegó ahí (login con Google u onboarding forzado tras registro), la
         única forma de cerrarlo es el botón "X" explícito (ver requisito de negocio). --}}
    <div x-show="show" x-cloak x-transition.opacity.duration.150ms @click.self="if (view !== 'onboarding') { show = false; $wire.resetModalState() }" class="auth-modal-overlay" style="position: fixed; inset: 0; background: rgba(0,0,0,.6); z-index: 1060; padding: 1rem;">
        <div class="shadow-lg position-relative auth-modal-dialog" :class="{ 'auth-modal-wide': view === 'register' }" style="max-height: 90vh; overflow: hidden; background-color: var(--color-modal-bg); border-radius: var(--radius-xl); display: flex; flex-direction: column;">
            {{-- Fila de iconos EN FLUJO NORMAL (no position:absolute superpuesta al
                 contenido) -- antes el título de cada vista quedaba a la misma altura que
                 la X porque los botones flotaban encima del primer contenido, con muy poco
                 padding para no chocar. Poniéndolos en su propia fila, arriba del todo,
                 el título de cada vista queda garantizado debajo, sin importar cuánto mida
                 el header de esa vista en particular.
                 El botón volver usa "visibility:hidden" (no x-show/display:none) cuando no
                 aplica -- necesita seguir OCUPANDO su espacio en el flex row para que el
                 botón cerrar quede siempre anclado a la derecha (con display:none, al
                 quedar un solo hijo flex, "space-between" lo habría movido a la izquierda).
                 Sin fondo circular en el de volver a propósito: el círculo gris queda solo
                 en cerrar, para que sea la acción visualmente dominante. --}}
            <div class="d-flex justify-content-between align-items-center" style="padding: .75rem .75rem 0 .75rem;">
                <button type="button" class="icon-back-btn" :style="view === 'register' ? '' : 'visibility: hidden'" @click="view = 'login'" aria-label="{{ __('auth.back_aria') }}">
                    <span class="material-symbols-rounded material-symbols-filled" style="color: #2b170f;">arrow_back</span>
                </button>

                <button type="button" class="icon-close-btn" @click="show = false; $wire.resetModalState()" aria-label="{{ __('auth.close_aria') }}">
                    <x-icon-close aria-hidden="true" />
                </button>
            </div>

            {{-- Overlay de carga entre "Google ya confirmó el login" (evento google-login-success,
                 disparado por auth-modal.js al recibir el postMessage del popup) y "el onboarding
                 quedó prellenado y visible o el login terminó" (switch-onboarding-view /
                 close-auth-modal, ver x-on:*.window arriba). Atado a un flag de Alpine en vez de
                 wire:loading porque necesitamos que arranque exactamente en ese evento -- no antes,
                 mientras el popup de Google todavía está esperando que el usuario elija cuenta -- y
                 wire:loading solo puede engancharse a que una request de Livewire esté en vuelo.
                 Cubre el modal (que a su vez ya está sobre el backdrop oscurecido de la tienda), no
                 la pantalla completa, para que el usuario no pierda contexto de dónde estaba. --}}
            <div x-show="googleLoading" x-cloak class="auth-modal-google-loading">
                <span class="material-symbols-rounded icon-spin fs-1 mb-3" style="color: var(--color-primary);">progress_activity</span>
                <p class="text-muted small mb-0">{{ __('auth.google_loading') }}</p>
            </div>

            {{-- x-on:scroll despacha un evento propio (en vez de dejar que phone-field
                 escuche el "scroll" crudo de window) porque escuchar en window captura
                 CUALQUIER scroll de la página -- incluido el del carrusel/slider del
                 home, que dispara scroll de forma ambiental -- y eso cerraba el dropdown
                 de país solo, sin que el usuario tocara el modal (confirmado con
                 Playwright). Acá se dispara solo cuando ESTE contenedor, el que de
                 verdad puede desalinear el dropdown position:fixed de su trigger, scrollea. --}}
            <div class="auth-modal-body" style="overflow-y: auto;" x-on:scroll="$dispatch('auth-modal-scrolled')">

                @if(session('status'))
                <div class="alert alert-success small text-center mb-3">{{ session('status') }}</div>
                @endif

                {{-- LOGIN --}}
                <div
                    x-show="view === 'login'"
                    x-transition:enter="auth-view-enter-active"
                    x-transition:enter-start="auth-view-enter-start"
                    x-transition:enter-end="auth-view-enter-end"
                >
                    <div class="text-center mb-2">
                        <span class="material-symbols-rounded material-symbols-filled fs-2 mb-2" style="color: var(--color-primary);">account_circle</span>
                        <h2 class="fw-semibold h4" style="color: #2b170f;">{{ __('auth.login_title') }}</h2>
                        <p class="text-muted small mb-0">{{ __('auth.account_needed_subtitle') }}</p>
                    </div>

                    <button type="button" class="btn w-100 d-flex align-items-center justify-content-center gap-2 mb-3 py-2" style="background-color: #fff; border: 1px solid #dadce0; color: #2b170f;" onclick="window.openGooglePopup()">
                        <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844a4.14 4.14 0 0 1-1.796 2.716v2.259h2.908c1.702-1.567 2.684-3.874 2.684-6.615z" />
                            <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.18l-2.908-2.259c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332A8.997 8.997 0 0 0 9 18z" />
                            <path fill="#FBBC05" d="M3.964 10.71A5.41 5.41 0 0 1 3.682 9c0-.593.102-1.17.282-1.71V4.958H.957A8.996 8.996 0 0 0 0 9c0 1.452.348 2.827.957 4.042l3.007-2.332z" />
                            <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0A8.997 8.997 0 0 0 .957 4.958L3.964 7.29C4.672 5.163 6.656 3.58 9 3.58z" />
                        </svg>
                        {{ __('auth.google_button') }}
                    </button>

                    @if($errorMessage)
                    <div class="alert alert-danger small text-center mb-3 auth-modal-inline-alert">{{ $errorMessage }}</div>
                    @endif

                    <div class="d-flex align-items-center mb-3">
                        <hr class="flex-grow-1">
                        <span class="px-3 text-muted small">{{ __('auth.or_email_divider') }}</span>
                        <hr class="flex-grow-1">
                    </div>

                    <form wire:submit.prevent="login">
                        <div class="mb-2">
                            <x-floating-input model="email" :value="$email" :label="__('auth.field_email')" type="email" />
                        </div>
                        <div class="mb-2">
                            <x-floating-input model="password" :value="$password" :label="__('auth.field_password')" type="password" />
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="form-check">
                                <input type="checkbox" wire:model="remember" class="form-check-input" id="authModalRemember">
                                <label class="form-check-label small text-muted" for="authModalRemember">{{ __('auth.remember_me') }}</label>
                            </div>
                            <a href="{{ route('password.request') }}" class="small">{{ __('auth.forgot_password_link') }}</a>
                        </div>
                        <button type="submit" class="btn btn-secondary w-100 py-2 fw-semibold" wire:loading.attr="disabled" wire:target="login">
                            <span wire:loading.remove wire:target="login">{{ __('auth.login_submit') }}</span>
                            <span wire:loading wire:target="login">{{ __('auth.login_submitting') }}</span>
                        </button>
                    </form>

                    <p class="text-center text-muted small mt-3 mb-0">
                        {{ __('auth.no_account_prompt') }} <a href="#" @click.prevent="view = 'register'">{{ __('auth.register_link') }}</a>
                    </p>
                </div>

                {{-- REGISTRO -- sin botón de Google ni separador a propósito: si el usuario
                     llegó acá es porque ya eligió crear cuenta con correo. Si prefiere Google,
                     puede volver con la flecha a la vista de login, donde esa opción sí sigue
                     disponible. Los datos de onboarding (celular, fecha de nacimiento) se piden
                     directo en este mismo formulario -- ver AuthModal::register(), que ya deja
                     al usuario con onboarding_completed_at seteado sin pasar por un segundo modal. --}}
                <div
                    x-show="view === 'register'"
                    x-transition:enter="auth-view-enter-active"
                    x-transition:enter-start="auth-view-enter-start"
                    x-transition:enter-end="auth-view-enter-end"
                >
                    <div class="text-center mb-3">
                        <h2 class="fw-semibold h4" style="color: #2b170f;">{{ __('auth.register_title') }}</h2>
                        <p class="text-muted small mb-0">{{ __('auth.account_needed_subtitle') }}</p>
                    </div>

                    @if($errorMessage)
                    <div class="alert alert-danger small text-center mb-3 auth-modal-inline-alert">{{ $errorMessage }}</div>
                    @endif

                    {{-- x-data del form: docType se entangla con Livewire porque el <select> ya
                         hace wire:model.live (un round-trip por cambio de tipo de documento, así
                         que entanglear no suma tráfico extra) y el maxlength dinámico del número
                         de documento lo necesita en vivo acá. docNumber/nombres/apellidos/fecha/
                         email/password/passwordConfirm en cambio NO se entanglan: los inputs reales
                         siguen en wire:model.blur (ver x-floating-input), son variables LOCALES de
                         Alpine espejadas a mano en cada @input (ver "extraInput" en cada campo) --
                         existen solo para que "isFormValid" pueda decidir, 100% en el cliente y sin
                         esperar ningún viaje al servidor, si ya se puede habilitar el botón "Crear
                         cuenta". "celularValid" lo actualiza el componente phone-field (ver x-effect
                         ahí). La
                         validación real de CADA campo sigue viviendo 100% en el backend
                         (rulesFor()) -- esto es únicamente feedback visual en vivo, nunca la
                         autoridad final (ej. el correo puede pasar el regex de acá y de todos
                         modos el servidor rechazarlo por ya estar en uso). --}}
                    <form
                        wire:submit.prevent="register"
                        x-data="{
                            docType: @entangle('regDocType').live,
                            touchedDocType: false,
                            docNumber: @js($regDocNumber),
                            nombres: @js($regNombres),
                            apellidos: @js($regApellidos),
                            fecha: @js($regFechaNacimiento),
                            email: @js($regEmail),
                            password: '',
                            passwordConfirm: '',
                            celularValid: false,
                            isNameValid(v) { return v.trim().length >= 2 && /^[\p{L}\s]+$/u.test(v); },
                            isDocNumberValid() {
                                if (!this.docNumber) return false;
                                if (this.docType === 'DNI') return /^\d{8}$/.test(this.docNumber);
                                if (this.docType === 'RUC') return /^\d{11}$/.test(this.docNumber);
                                if (this.docType === 'PASAPORTE') return /^[A-Za-z0-9]{5,15}$/.test(this.docNumber);
                                return false;
                            },
                            get isFormValid() {
                                return this.docType !== ''
                                    && this.isDocNumberValid()
                                    && this.isNameValid(this.nombres)
                                    && this.isNameValid(this.apellidos)
                                    && this.celularValid
                                    && this.fecha !== '' && !isNaN(new Date(this.fecha)) && new Date(this.fecha) <= new Date()
                                    && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.email)
                                    && this.password.length >= 8
                                    && this.passwordConfirm.length > 0 && this.passwordConfirm === this.password;
                            },
                        }"
                    >
                        <div class="row gx-3 gy-3 mb-2">
                            <div class="col-6">
                                {{-- col-6, igual que Nombres -- antes era col-4 y se veía más
                                     angosto que el resto de campos de la fila de abajo. --}}
                                <div class="auth-modal-floating" :class="{ 'has-value': docType !== '', 'is-invalid': touchedDocType && docType === '' }">
                                    <select class="form-select" id="regDocType" wire:model.live="regDocType" required
                                        @blur="touchedDocType = true" @change="touchedDocType = true">
                                        {{-- Sin texto -- el label ("Tipo de Documento") ya hace de
                                             placeholder centrado en reposo (ver .auth-modal-floating);
                                             si esta opción tuviera texto ("Seleccione...") se
                                             mostraría AL MISMO TIEMPO que el label, superpuestos. --}}
                                        <option value="" aria-label="{{ __('auth.field_doc_type_placeholder') }}"></option>
                                        <option value="DNI">{{ __('auth.doc_type_dni') }}</option>
                                        <option value="RUC">{{ __('auth.doc_type_ruc') }}</option>
                                        <option value="PASAPORTE">{{ __('auth.doc_type_passport') }}</option>
                                    </select>
                                    <label for="regDocType">{{ __('auth.field_doc_type') }} <span class="text-danger">*</span></label>
                                    <div class="auth-modal-error-slot">
                                        <template x-if="touchedDocType && docType === ''">
                                            <span class="auth-modal-error"><span class="auth-modal-error-dot"></span>{{ __('auth.validation.doc_type_required') }}</span>
                                        </template>
                                        @error('regDocType') <span class="auth-modal-error"><span class="auth-modal-error-dot"></span>{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                {{-- maxlengthExpr: 8 para DNI, 11 para RUC, 15 para pasaporte -- el
                                     backend (AuthModal::docNumberRule()) valida el largo real igual,
                                     esto es solo para no dejar tipear de más en la UI. --}}
                                <x-floating-input model="regDocNumber" :value="$regDocNumber" :label="__('auth.field_doc_number')" required
                                    maxlengthExpr="docType === 'DNI' ? 8 : (docType === 'RUC' ? 11 : 15)"
                                    extraInput="docNumber = $el.value"
                                    validExpr="docType === 'DNI' ? /^\d{8}$/.test(value) : (docType === 'RUC' ? /^\d{11}$/.test(value) : (docType === 'PASAPORTE' ? /^[A-Za-z0-9]{5,15}$/.test(value) : false))"
                                    :error-message="__('auth.validation.doc_number_invalid')" />
                            </div>
                        </div>
                        <div class="row gx-3 gy-3 mb-2">
                            <div class="col-6">
                                {{-- extraInput reemplaza en vivo cualquier carácter que no sea letra/espacio
                                     -- mismo criterio (letras Unicode + espacios) que el regex del backend
                                     (regNombres.regex en rulesFor()), que es la validación que de verdad
                                     importa; esto es solo para no dejar tipear números/símbolos. --}}
                                <x-floating-input model="regNombres" :value="$regNombres" :label="__('auth.field_first_name')" required
                                    extraInput="$el.value = $el.value.replace(/[^\p{L}\s]/gu, ''); nombres = $el.value"
                                    validExpr="value.trim().length >= 2 && /^[\p{L}\s]+$/u.test(value)"
                                    :error-message="__('auth.validation.name_letters_only')" />
                            </div>
                            <div class="col-6">
                                <x-floating-input model="regApellidos" :value="$regApellidos" :label="__('auth.field_last_name')" required
                                    extraInput="$el.value = $el.value.replace(/[^\p{L}\s]/gu, ''); apellidos = $el.value"
                                    validExpr="value.trim().length >= 2 && /^[\p{L}\s]+$/u.test(value)"
                                    :error-message="__('auth.validation.name_letters_only')" />
                            </div>
                        </div>
                        <div class="row gx-3 gy-3 mb-2">
                            <div class="col-12">
                                <x-phone-field
                                    country-model="regPhoneCountryCode"
                                    number-model="regCelular"
                                    :country-value="$regPhoneCountryCode"
                                    :number-value="$regCelular"
                                    :countries="$countryCodes"
                                />
                            </div>
                        </div>
                        <div class="row gx-3 gy-3 mb-2">
                            <div class="col-6">
                                <x-floating-input model="regFechaNacimiento" :value="$regFechaNacimiento" :label="__('auth.field_birth_date')" type="date" required
                                    extraInput="fecha = $el.value"
                                    validExpr="value !== '' && !isNaN(new Date(value)) && new Date(value) <= new Date()"
                                    :error-message="__('auth.validation.birth_date_invalid')" />
                            </div>
                            <div class="col-6">
                                <x-floating-input model="regEmail" :value="$regEmail" :label="__('auth.field_email')" type="email" required
                                    extraInput="email = $el.value"
                                    validExpr="/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)"
                                    :error-message="__('auth.validation.email_invalid')" />
                            </div>
                        </div>
                        <div class="row gx-3 gy-3 mb-3">
                            <div class="col-6">
                                <x-floating-input model="regPassword" :value="$regPassword" :label="__('auth.field_password')" type="password" required
                                    extraInput="password = $el.value"
                                    validExpr="value.length >= 8"
                                    :error-message="__('auth.password_hint_min_length')" />
                            </div>
                            <div class="col-6">
                                <x-floating-input model="regPasswordConfirmation" :value="$regPasswordConfirmation" :label="__('auth.field_confirm_password')" type="password" required
                                    extraInput="passwordConfirm = $el.value"
                                    validExpr="value.length > 0 && value === password"
                                    :error-message="__('auth.password_hint_mismatch')" />
                            </div>
                        </div>
                        <button type="submit" class="btn btn-secondary w-100 py-2 fw-semibold" wire:loading.attr="disabled" wire:target="register" :disabled="!isFormValid">
                            <span wire:loading.remove wire:target="register">{{ __('auth.register_submit') }}</span>
                            <span wire:loading wire:target="register">{{ __('auth.register_submitting') }}</span>
                        </button>
                    </form>

                    <p class="text-center text-muted small mt-2 mb-0">
                        {{ __('auth.have_account_prompt') }} <a href="#" @click.prevent="view = 'login'">{{ __('auth.login_link') }}</a>
                    </p>
                </div>

                {{-- ONBOARDING --}}
                <div
                    x-show="view === 'onboarding'"
                    x-transition:enter="auth-view-enter-active"
                    x-transition:enter-start="auth-view-enter-start"
                    x-transition:enter-end="auth-view-enter-end"
                >
                    <div class="text-center mb-2">
                        <h2 class="fw-semibold h4" style="color: #2b170f;">{{ __('auth.onboarding_title') }}</h2>
                        <p class="text-muted small mb-0">{{ __('auth.onboarding_subtitle') }}</p>
                    </div>

                    <form wire:submit.prevent="completeOnboarding">
                        <div class="row gx-3 gy-2 mb-3">
                            <div class="col-6">
                                <x-floating-input model="obNombres" :value="$obNombres" :label="__('auth.field_first_name')" />
                            </div>
                            <div class="col-6">
                                <x-floating-input model="obApellidos" :value="$obApellidos" :label="__('auth.field_last_name')" />
                            </div>
                            <div class="col-12">
                                <x-phone-field
                                    country-model="obPhoneCountryCode"
                                    number-model="obCelular"
                                    :country-value="$obPhoneCountryCode"
                                    :number-value="$obCelular"
                                    :countries="$countryCodes"
                                />
                            </div>
                            <div class="col-12">
                                <x-floating-input model="obFechaNacimiento" :value="$obFechaNacimiento" :label="__('auth.field_birth_date')" type="date" />
                            </div>
                        </div>

                        <button type="submit" class="btn btn-secondary w-100 py-2 fw-semibold mb-4" wire:loading.attr="disabled" wire:target="completeOnboarding">
                            <span wire:loading.remove wire:target="completeOnboarding">{{ __('auth.continue') }}</span>
                            <span wire:loading wire:target="completeOnboarding">{{ __('auth.saving') }}</span>
                        </button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>