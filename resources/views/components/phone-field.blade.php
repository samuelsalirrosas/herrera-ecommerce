@php
    // Windows no renderiza de forma confiable los emoji de bandera regional-indicator
    // (🇵🇪, 🇺🇸, etc.) en la mayoría de navegadores -- por eso este picker no usa emoji,
    // sino la librería flag-icons (SVG reales, clase "fi fi-{iso}", cargada vía CDN en
    // layouts/app.blade.php).
    //
    // Este componente reúne TODO el campo "Celular" (label, combo de país + input,
    // hint de validación en vivo, y los dos @error) para que registro y onboarding
    // -- que comparten exactamente este campo -- no puedan divergir entre sí.
    //
    // La lógica (posición del dropdown, búsqueda, validación en vivo) vive en
    // public/js/phone-field.js (Alpine.data('phoneField', ...)), no inline acá --
    // es demasiada lógica para expresarla legible como string dentro de atributos
    // Blade/Alpine.
    $selected = collect($countries)->firstWhere('dial', $countryValue) ?? ['iso' => 'pe', 'dial' => $countryValue];
@endphp
{{-- wire:ignore: este bloque es enteramente propiedad de Alpine (dropdown, búsqueda,
     validación en vivo) -- así Livewire nunca lo re-renderiza/morphea cuando OTRA
     propiedad del componente cambia (ej. el blur de este mismo input), y el estado de
     Alpine (open, iso, dial, number) queda intacto sin depender de que el morph
     preserve todo correctamente. Ver resync() en phone-field.js para el único caso en
     que SÍ hace falta refrescar iso/dial/number desde $wire (prefill externo, ej. al
     abrir onboarding desde el carrito). Los dos @error de abajo quedan FUERA de este
     div a propósito, para que sigan actualizándose con cada validación. --}}
<div
    wire:ignore
    x-data="phoneField({
        iso: @js(strtolower($selected['iso'])),
        dial: @js($selected['dial']),
        number: @js($numberValue),
        countryModel: @js($countryModel),
        numberModel: @js($numberModel),
        countries: @js(collect($countries)->map(fn ($c) => ['iso' => $c['iso'], 'dial' => $c['dial']])->values()),
    })"
    x-on:click.outside="open = false"
    x-on:auth-modal-scrolled.window="open = false"
    x-on:keydown.escape.window="open = false"
    x-on:open-onboarding-modal.window="resync()"
    x-on:switch-onboarding-view.window="resync()"
    {{-- Espeja isValid hacia "celularValid" del x-data ANCESTRO (el <form> de
         registro, ver auth-modal.blade.php) para que el botón "Crear cuenta"
         pueda saber si el celular es válido sin reimplementar la validación de
         libphonenumber ahí. El guard "typeof celularValid !== 'undefined'" es a
         propósito: este mismo componente también se usa en onboarding, cuyo
         <form> NO declara esa variable -- sin el guard, la asignación crearía
         una global "window.celularValid" silenciosa en ese caso. --}}
    x-effect="if (typeof celularValid !== 'undefined') celularValid = (isValid === true)"
>
    <div class="auth-modal-phone-group">
        <div class="position-relative auth-modal-country-picker">
            <button
                type="button"
                x-ref="trigger"
                class="auth-modal-country-trigger"
                @click="toggleOpen()"
                aria-haspopup="listbox"
                :aria-expanded="open"
                aria-label="Código de país"
            >
                <span class="fi" :class="'fi-' + iso"></span>
                <span class="small" x-text="dial"></span>
                <span class="material-symbols-rounded material-symbols-filled auth-modal-country-trigger-caret" style="font-size: inherit;">keyboard_arrow_down</span>
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition.opacity.duration.100ms
                :style="dropStyle"
                class="auth-modal-country-dropdown"
                role="listbox"
            >
                <div class="auth-modal-country-search-wrap">
                    <span class="material-symbols-rounded material-symbols-filled auth-modal-country-search-icon" style="font-size: inherit;">search</span>
                    <input
                        x-ref="search"
                        x-model="search"
                        type="text"
                        class="auth-modal-country-search"
                        placeholder="Buscar país..."
                        autocomplete="off"
                    >
                </div>
                <div class="auth-modal-country-options">
                    @foreach($countries as $country)
                        <button
                            type="button"
                            class="auth-modal-country-option"
                            role="option"
                            x-show="matchesSearch(@js($country['name']))"
                            @click="selectCountry(@js(strtolower($country['iso'])), @js($country['dial']))"
                        >
                            <span class="fi fi-{{ strtolower($country['iso']) }}"></span>
                            <span class="auth-modal-country-option-name">{{ $country['name'] }}</span>
                            <span class="auth-modal-country-option-dial text-muted">{{ $country['dial'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Mismo patrón floating label que el componente floating-input (ver ese
             componente para el porqué), pero acá "number" YA es el estado
             de Alpine que rastrea el valor (usado también por el getter "isValid"), así que
             el botón de limpiar no necesita un "hasValue" aparte -- reusa "number"
             directamente. Limpia SOLO el número, nunca el país/bandera seleccionados. --}}
        <div class="auth-modal-floating auth-modal-phone-number-wrap" :class="{ 'has-value': number.length > 0, 'is-invalid': showError }">
            <input
                type="tel"
                x-model="number"
                x-ref="numberInput"
                :placeholder="placeholder"
                wire:model.blur="{{ $numberModel }}"
                id="{{ $numberModel }}"
                class="form-control"
                @blur="touched = true"
            >
            <label for="{{ $numberModel }}">{{ __('auth.field_phone') }} <span class="text-danger">*</span></label>
            <button
                type="button"
                class="btn-clear-field"
                x-show="number.length > 0"
                x-cloak
                tabindex="-1"
                aria-label="{{ __('auth.clear_field_aria') }}"
                @click="
                    number = '';
                    $refs.numberInput.dispatchEvent(new Event('blur', { bubbles: true }));
                    $refs.numberInput.focus();
                "
            >&times;</button>
            <div class="auth-modal-error-slot">
                <template x-if="showRequiredError">
                    <span class="auth-modal-error"><span class="auth-modal-error-dot"></span>{{ __('auth.validation.phone_required') }}</span>
                </template>
                <template x-if="showInvalidError">
                    <span class="auth-modal-error"><span class="auth-modal-error-dot"></span>{{ __('auth.validation.phone_invalid') }}</span>
                </template>
            </div>
        </div>
    </div>
</div>
@error($countryModel) <span class="text-danger small">{{ $message }}</span> @enderror
@error($numberModel) <span class="text-danger small">{{ $message }}</span> @enderror
