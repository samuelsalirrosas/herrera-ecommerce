<?php

namespace App\Livewire;

use App\Models\User;
use App\Rules\ValidPhoneForCountry;
use App\Services\Auth\UserAuthenticator;
use App\Support\CountryCodes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;

class AuthModal extends Component
{
    // show/view solo se usan para calcular el estado INICIAL en mount() (carga de página
    // con ?auth=login|onboarding). Después de eso, Alpine es dueño exclusivo de la
    // visibilidad del modal — abrir/cerrar/cambiar de pestaña no vuelve a tocar el servidor.
    public bool $show = false;
    public string $view = 'login'; // login | register | onboarding
    public ?string $intendedUrl = null;
    public string $errorMessage = '';

    // Login
    public $email = '';
    public $password = '';
    public $remember = false;

    // Registro -- incluye los mismos datos que antes se pedían en un modal de
    // onboarding aparte (celular, fecha de nacimiento): el registro por email
    // ya deja al usuario con el onboarding completo en un solo paso.
    public $regDocType = '';
    public $regDocNumber = '';
    public $regNombres = '';
    public $regApellidos = '';
    public $regEmail = '';
    public $regPassword = '';
    public $regPasswordConfirmation = '';
    public $regCelular = '';
    public $regPhoneCountryCode = '+51';
    public $regFechaNacimiento = '';

    // Onboarding
    public $obNombres = '';
    public $obApellidos = '';
    public $obCelular = '';
    public $obPhoneCountryCode = '+51';
    public $obFechaNacimiento = '';

    public function mount()
    {
        $authFlag = request()->query('auth');

        if ($authFlag === 'login' && ! Auth::check()) {
            $this->view = 'login';
            $this->intendedUrl = session('url.intended');
            $this->show = true;
        } elseif ($authFlag === 'onboarding' && Auth::check() && ! Auth::user()->hasCompletedOnboarding()) {
            $this->prefillOnboarding();
            $this->view = 'onboarding';
            $this->intendedUrl = session('url.intended');
            $this->show = true;
        }
    }

    public function updated($propertyName)
    {
        $rules = $this->rulesFor($this->view);

        if (isset($rules[$propertyName])) {
            $this->validateOnly($propertyName, $rules, $this->messages());
        }
    }

    public function login()
    {
        $this->errorMessage = '';
        $this->validate($this->rulesFor('login'), $this->messages());

        if (! UserAuthenticator::attempt($this->email, $this->password, $this->remember)) {
            $this->addError('email', __('auth.errors.invalid_credentials'));
            return;
        }

        $this->email = '';
        $this->password = '';

        // UserAuthenticator::attempt() ya corrió session()->regenerate() (protección estándar
        // contra fijación de sesión al loguearse), que también regenera el token CSRF guardado en
        // sesión. Este proyecto no tiene <meta name="csrf-token"> en el layout, así que Livewire
        // depende 100% de window.livewireScriptConfig.csrf -- un valor capturado UNA vez al cargar
        // la página, que Livewire nunca refresca solo. Si acá seguimos el camino normal
        // (afterAuthenticated() -> finish(), que solo cierra el modal por JS sin recargar),
        // window.livewireScriptConfig queda con el token viejo y la SIGUIENTE petición Livewire de
        // esa misma carga -- cualquier click, no solo otro login -- revienta con 419
        // ("Cannot read properties of undefined (reading 'csrf')" en consola, y el componente que
        // la disparó se queda pegado en su estado de loading). register()/completeOnboarding() no
        // regeneran el token, así que ese camino (afterAuthenticated()) sigue sirviendo para ellos.
        // Acá la única forma de que el navegador reconstruya window.livewireScriptConfig con el
        // token nuevo es una recarga completa.
        // url()->previous() (ni url()->current() ni request()->url()): url()->current() pasa
        // por el generador de rutas y, con setlocale/URL::defaults() fijando {locale}, duplicaba
        // el prefijo en cada redirect (/es/es/es/...). request()->url() se probó como reemplazo
        // pero resultó en otro bug real, encontrado en vivo probando el login desde /carrito (el
        // caso más común -- CartComponent::irAlCheckout() abre este modal vía dispatch(
        // 'open-login-modal'), NO con un redirect a "?auth=login", así que $this->intendedUrl
        // (que solo se llena en mount() cuando SÍ llega ese query param) queda null y esta línea
        // es la que de verdad decide el target): dentro de una acción Livewire, request()->url()
        // es la URL del propio endpoint AJAX ("/livewire/update"), NO la página real -- el modal
        // terminaba redirigiendo el navegador ahí, un endpoint POST-only, con 405 Method Not
        // Allowed. url()->previous() lee el header Referer (la página real que disparó el
        // fetch/XHR de Livewire) sin pasar por el generador de rutas -- resuelve el motivo
        // original (nada de "/es/es/es/") sin caer en el bug de request()->url().
        $target = $this->intendedUrl ?: url()->previous();
        $this->intendedUrl = null;

        if (! Auth::user()->hasCompletedOnboarding()) {
            $target .= (str_contains($target, '?') ? '&' : '?').'auth=onboarding';
        }

        $this->redirect($target);
    }

    public function register()
    {
        $this->errorMessage = '';
        $this->validate($this->rulesFor('register'), $this->messages());

        UserAuthenticator::register(
            $this->regNombres,
            $this->regApellidos,
            $this->regEmail,
            $this->regPassword,
            $this->regCelular,
            $this->regPhoneCountryCode,
            $this->regFechaNacimiento,
            $this->regDocType,
            $this->regDocNumber,
        );

        $this->reset([
            'regNombres', 'regApellidos', 'regEmail', 'regPassword', 'regPasswordConfirmation',
            'regCelular', 'regFechaNacimiento', 'regDocType', 'regDocNumber',
        ]);
        $this->regPhoneCountryCode = '+51';

        // Sin forceOnboarding: el registro ya incluyó celular y fecha de nacimiento
        // en el mismo formulario, así que afterAuthenticated() ve hasCompletedOnboarding()
        // en true y cierra el modal directo, sin pasar por la vista de onboarding.
        $this->afterAuthenticated();
    }

    public function completeOnboarding()
    {
        $this->validate($this->rulesFor('onboarding'), $this->messages());

        if (Auth::check()) {
            Auth::user()->update([
                'name' => trim("{$this->obNombres} {$this->obApellidos}"),
                'phone' => $this->obCelular,
                'phone_country_code' => $this->obPhoneCountryCode,
                'birth_date' => $this->obFechaNacimiento,
                'onboarding_completed_at' => now(),
            ]);

            $this->finish();
            return;
        }

        // Sin Auth::user(): venimos de una cuenta de Google nueva que
        // GoogleAuthController::callback() dejó "pendiente" en sesión (no
        // creó el User todavía -- ver comentario ahí). Recién ACÁ, al
        // guardar el onboarding, se crea el registro real y se loguea.
        $pending = session('pending_google_signup');

        if (! $pending) {
            // Ni logueado ni con datos pendientes: la sesión se perdió/expiró
            // entre el popup de Google y este submit. No hay nada que crear.
            $this->errorMessage = __('auth.errors.session_expired');
            return;
        }

        $user = User::create([
            'name' => trim("{$this->obNombres} {$this->obApellidos}"),
            'email' => $pending['email'],
            'google_id' => $pending['google_id'],
            'avatar' => $pending['avatar'],
            'password' => null,
            'email_verified_at' => now(),
            'phone' => $this->obCelular,
            'phone_country_code' => $this->obPhoneCountryCode,
            'birth_date' => $this->obFechaNacimiento,
            'onboarding_completed_at' => now(),
        ]);

        session()->forget('pending_google_signup');
        Auth::login($user, remember: true);

        $this->finish();
    }

    #[On('google-login-success')]
    public function handleGoogleSuccess()
    {
        if (Auth::check()) {
            $this->afterAuthenticated();
            return;
        }

        $pending = session('pending_google_signup');

        if ($pending) {
            // Cuenta de Google nueva: todavía no hay User ni sesión autenticada
            // (ver GoogleAuthController::callback()). Prellenamos el onboarding
            // con los datos pendientes de sesión en vez de Auth::user().
            $this->prefillOnboardingFromPending($pending);
            $this->dispatch('switch-onboarding-view');
            return;
        }

        // Ni autenticado ni con datos pendientes -- no debería pasar en un uso
        // normal (sesión perdida entre el popup y este evento).
        $this->errorMessage = __('auth.errors.google_failed');
        $this->dispatch('force-modal-open');
    }

    #[On('google-login-error')]
    public function handleGoogleError()
    {
        $this->errorMessage = __('auth.errors.google_failed');
        $this->dispatch('force-modal-open');
    }

    private function afterAuthenticated(bool $forceOnboarding = false)
    {
        $user = Auth::user();

        // TEMPORAL: diagnóstico del bug "onboarding llega vacío con cuenta de Google nueva".
        // Confirma, en el momento exacto en que se decide el prefill, quién es Auth::user() y
        // qué sesión está resolviendo la request -- para correlacionar con storage/logs y la
        // fila real en `users` en la próxima reproducción real (no sintética).
        Log::info('AuthModal::afterAuthenticated', [
            'session_id' => session()->getId(),
            'auth_id' => $user?->id,
            'auth_name' => $user?->name,
            'auth_birth_date' => $user?->birth_date?->toDateString(),
            'auth_onboarding_completed_at' => $user?->onboarding_completed_at?->toDateTimeString(),
            'forceOnboarding' => $forceOnboarding,
        ]);

        if ($forceOnboarding || ! $user->hasCompletedOnboarding()) {
            $this->prefillOnboarding($user);
            $this->dispatch('switch-onboarding-view');
            return;
        }

        $this->finish();
    }

    private function prefillOnboarding($user = null)
    {
        $user ??= Auth::user();

        if (! $user) {
            return;
        }

        [$primerNombre, $resto] = array_pad(explode(' ', $user->name, 2), 2, '');
        $this->obNombres = $primerNombre;
        $this->obApellidos = $resto;
        $this->obCelular = $user->phone ?? '';
        $this->obPhoneCountryCode = $user->phone_country_code ?? '+51';
        $this->obFechaNacimiento = $user->birth_date?->format('Y-m-d') ?? '';

        // TEMPORAL: ver comentario en afterAuthenticated().
        Log::info('AuthModal::prefillOnboarding result', [
            'obNombres' => $this->obNombres,
            'obApellidos' => $this->obApellidos,
            'obCelular' => $this->obCelular,
            'obFechaNacimiento' => $this->obFechaNacimiento,
        ]);
    }

    /**
     * Igual que prefillOnboarding(), pero para una cuenta de Google nueva que
     * todavía no tiene User (los datos vienen del array "pendiente" en
     * sesión que dejó GoogleAuthController::callback(), no de Auth::user()).
     */
    private function prefillOnboardingFromPending(array $pending): void
    {
        [$primerNombre, $resto] = array_pad(explode(' ', $pending['name'] ?? '', 2), 2, '');
        $this->obNombres = $primerNombre;
        $this->obApellidos = $resto;
        $this->obCelular = '';
        $this->obPhoneCountryCode = '+51';
        $this->obFechaNacimiento = $pending['birth_date'] ?? '';
    }

    /**
     * Se llama desde el cliente (Alpine) cada vez que el modal se cierra --
     * limpia los errores de validación y el mensaje general para que no
     * sigan apareciendo si el usuario lo vuelve a abrir.
     */
    public function resetModalState(): void
    {
        $this->resetValidation();
        $this->errorMessage = '';
    }

    private function finish()
    {
        $this->dispatch('close-auth-modal');
        $this->dispatch('auth-updated');

        $target = $this->intendedUrl;
        $this->intendedUrl = null;

        if ($target) {
            $this->redirect($target);
        }
    }

    private function rulesFor(string $view): array
    {
        return match ($view) {
            'login' => [
                'email' => 'required|email',
                'password' => 'required|string',
            ],
            'register' => [
                // regex: mismo criterio (solo letras/espacios/acentos) que el filtro en
                // vivo de x-floating-input (ver auth-modal.blade.php, "extraInput") --
                // ese filtro es solo UX, el backend nunca debe confiar únicamente en él.
                'regNombres' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\s]+$/u'],
                'regApellidos' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\s]+$/u'],
                'regDocType' => 'required|in:DNI,RUC,PASAPORTE',
                'regDocNumber' => ['required', 'string', $this->docNumberRule()],
                'regEmail' => 'required|email|unique:users,email',
                'regPassword' => 'required|string|min:8',
                'regPasswordConfirmation' => 'required|same:regPassword',
                'regPhoneCountryCode' => 'required|string|regex:/^\+\d{1,4}$/',
                'regCelular' => ['required', 'string', new ValidPhoneForCountry('regPhoneCountryCode')],
                'regFechaNacimiento' => 'required|date|before_or_equal:today',
            ],
            'onboarding' => [
                'obNombres' => 'required|string|min:2',
                'obApellidos' => 'required|string|min:2',
                'obPhoneCountryCode' => 'required|string|regex:/^\+\d{1,4}$/',
                'obCelular' => ['required', 'string', new ValidPhoneForCountry('obPhoneCountryCode')],
                'obFechaNacimiento' => 'required|date|before_or_equal:today',
            ],
            default => [],
        };
    }

    /**
     * DNI: 8 dígitos exactos. RUC: 11 dígitos exactos. Pasaporte: alfanumérico,
     * 5 a 15 caracteres (formato libre entre países). Closure en vez de una
     * regex por tipo porque el largo válido depende de regDocType, que solo
     * se conoce en tiempo de ejecución -- $this->regDocType ya está seteado
     * para acá (Livewire asigna las properties antes de correr validate()).
     */
    private function docNumberRule(): \Closure
    {
        return function (string $attribute, $value, \Closure $fail) {
            $value = (string) $value;

            $valid = match ($this->regDocType) {
                'DNI' => (bool) preg_match('/^\d{8}$/', $value),
                'RUC' => (bool) preg_match('/^\d{11}$/', $value),
                'PASAPORTE' => (bool) preg_match('/^[A-Za-z0-9]{5,15}$/', $value),
                default => false,
            };

            if (! $valid) {
                $fail(__('auth.validation.doc_number_invalid'));
            }
        };
    }

    private function messages(): array
    {
        return [
            'email.required' => __('auth.validation.email_required'),
            'email.email' => __('auth.validation.email_invalid'),
            'password.required' => __('auth.validation.password_required'),

            'regNombres.required' => __('auth.validation.name_required'),
            'regNombres.regex' => __('auth.validation.name_letters_only'),
            'regApellidos.required' => __('auth.validation.last_name_required'),
            'regApellidos.regex' => __('auth.validation.name_letters_only'),
            'regDocType.required' => __('auth.validation.doc_type_required'),
            'regDocNumber.required' => __('auth.validation.doc_number_required'),
            'regEmail.required' => __('auth.validation.email_required'),
            'regEmail.email' => __('auth.validation.email_invalid'),
            'regEmail.unique' => __('auth.validation.email_unique'),
            'regPassword.required' => __('auth.validation.password_required'),
            'regPassword.min' => __('auth.validation.password_min'),
            'regPasswordConfirmation.required' => __('auth.validation.password_confirmation_required'),
            'regPasswordConfirmation.same' => __('auth.validation.password_mismatch'),
            'regPhoneCountryCode.required' => __('auth.validation.country_code_required'),
            'regCelular.required' => __('auth.validation.phone_required'),
            'regFechaNacimiento.required' => __('auth.validation.birth_date_required'),
            'regFechaNacimiento.date' => __('auth.validation.birth_date_invalid'),
            'regFechaNacimiento.before_or_equal' => __('auth.validation.birth_date_future'),

            'obNombres.required' => __('auth.validation.name_required'),
            'obApellidos.required' => __('auth.validation.last_name_required'),
            'obPhoneCountryCode.required' => __('auth.validation.country_code_required'),
            'obCelular.required' => __('auth.validation.phone_required'),
            'obFechaNacimiento.required' => __('auth.validation.birth_date_required'),
            'obFechaNacimiento.date' => __('auth.validation.birth_date_invalid'),
            'obFechaNacimiento.before_or_equal' => __('auth.validation.birth_date_future'),
        ];
    }

    public function render()
    {
        return view('livewire.auth-modal', [
            'countryCodes' => CountryCodes::all(),
        ]);
    }
}
