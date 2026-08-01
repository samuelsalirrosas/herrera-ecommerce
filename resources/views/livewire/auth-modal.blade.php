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

        /* Floating label: ".form-floating" es de Bootstrap (bundle del proyecto), no se
           reimplementa acá. Esto solo agrega el botón "x" de limpiar, le hace espacio al
           input para que el texto no quede debajo del botón, y evita que labels largos
           ("Fecha de nacimiento *") se envuelvan a 2 líneas y se solapen con el valor en
           columnas angostas (probado en 375px de ancho -- el label de Bootstrap por
           default no trunca). Ver components/floating-input.blade.php para el resto. */
        .auth-modal-floating .form-control {
            padding-right: 2.25rem;
        }

        .auth-modal-floating label {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: calc(100% - 2.25rem);
            font-size: .85rem;
        }

        .auth-modal-floating .btn-clear-field {
            position: absolute;
            right: .4rem;
            top: 50%;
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

        /* Grupo "código de país + celular": el picker (ver components/phone-field.blade.php)
           y el input se pintan pegados, con las esquinas EXTERIORES redondeadas igual que
           el resto de inputs del modal y sin radius en la costura interior donde se tocan.
           10px, NO el .25rem por default de Bootstrap: public/css/style.css pisa
           ".form-control" con "border-radius: 10px" (y "height: 50px") para todo el sitio,
           así que ese es el radius real que hay que igualar acá -- confirmado inspeccionando
           el estilo computado del input en el navegador, no asumido de la hoja de Bootstrap. */
        .auth-modal-phone-group {
            display: flex;
            align-items: stretch;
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
            height: 100%;
            padding: .375rem .5rem;
            background-color: #fff;
            border: 1px solid #ced4da;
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
        <div class="shadow-lg position-relative" style="max-width: 440px; width: 100%; max-height: 90vh; overflow: hidden; background-color: var(--color-modal-bg); border-radius: var(--radius-xl); display: flex; flex-direction: column;">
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
                    <i class="fas fa-arrow-left" style="color: #2b170f;"></i>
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
                <i class="fas fa-spinner fa-spin fs-1 mb-3" style="color: var(--color-primary);"></i>
                <p class="text-muted small mb-0">{{ __('auth.google_loading') }}</p>
            </div>

            {{-- x-on:scroll despacha un evento propio (en vez de dejar que phone-field
                 escuche el "scroll" crudo de window) porque escuchar en window captura
                 CUALQUIER scroll de la página -- incluido el del carrusel/slider del
                 home, que dispara scroll de forma ambiental -- y eso cerraba el dropdown
                 de país solo, sin que el usuario tocara el modal (confirmado con
                 Playwright). Acá se dispara solo cuando ESTE contenedor, el que de
                 verdad puede desalinear el dropdown position:fixed de su trigger, scrollea. --}}
            <div style="overflow-y: auto; padding: .5rem 2.5rem 1rem;" x-on:scroll="$dispatch('auth-modal-scrolled')">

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
                        <i class="fas fa-user-circle fs-2 mb-2" style="color: var(--color-primary);"></i>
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

                    <form wire:submit.prevent="register">
                        <div class="row gx-3 gy-2 mb-2">
                            <div class="col-6">
                                <x-floating-input model="regNombres" :value="$regNombres" :label="__('auth.field_first_name')" />
                            </div>
                            <div class="col-6">
                                <x-floating-input model="regApellidos" :value="$regApellidos" :label="__('auth.field_last_name')" />
                            </div>
                            <div class="col-12">
                                <x-phone-field
                                    country-model="regPhoneCountryCode"
                                    number-model="regCelular"
                                    :country-value="$regPhoneCountryCode"
                                    :number-value="$regCelular"
                                    :countries="$countryCodes"
                                />
                            </div>
                            <div class="col-12">
                                <x-floating-input model="regFechaNacimiento" :value="$regFechaNacimiento" :label="__('auth.field_birth_date')" type="date" />
                            </div>
                        </div>
                        <div class="mb-2">
                            <x-floating-input model="regEmail" :value="$regEmail" :label="__('auth.field_email')" type="email" />
                        </div>
                        <div class="mb-2">
                            <x-floating-input model="regPassword" :value="$regPassword" :label="__('auth.field_password')" type="password" />
                        </div>
                        <div class="mb-3">
                            <x-floating-input model="regPasswordConfirmation" :value="$regPasswordConfirmation" :label="__('auth.field_confirm_password')" type="password" />
                        </div>
                        <button type="submit" class="btn btn-secondary w-100 py-2 fw-semibold" wire:loading.attr="disabled" wire:target="register">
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