@props([
    'model',
    'value',
    'label',
    'type' => 'text',
])
{{--
    Floating label vía ".form-floating" NATIVO de Bootstrap (ya viene en el bundle del
    proyecto, css/bootstrap.min.css) -- funciona solo con CSS (":placeholder-shown" +
    selector de hermano), sin JS, siempre que el <input> tenga placeholder=" " y el
    <label> venga DESPUÉS del input en el DOM. Confirmado en el navegador que type="date"
    no soporta el atributo placeholder, así que ahí el label queda SIEMPRE arriba/chico en
    vez de centrado -- es el comportamiento esperado (el propio date picker del navegador
    ya muestra su placeholder "dd/mm/yyyy"), no un bug.

    El botón "x" para limpiar SÍ necesita JS -- ":not(:placeholder-shown)" no sirve para
    decidir cuándo mostrarlo porque nunca aplica en type="date" (ver arriba). "hasValue" es
    un flag de Alpine que se recalcula en cada @input, no un espejo del valor -- el input
    real sigue siendo la única fuente de verdad, hasValue solo decide si el botón se ve.

    x-on:switch-onboarding-view / open-onboarding-modal: re-sincroniza hasValue cuando el
    campo se prellena DESPUÉS del primer render (login existente sin onboarding completo,
    o "Proceder al pago" desde el carrito) -- sin esto el botón "x" no aparecía en un campo
    ya prellenado porque nunca disparó su propio evento "input" (mismo tipo de bug que
    resync() en phone-field.js, ver ese archivo para el caso equivalente del combo de país).
--}}
<div
    class="form-floating auth-modal-floating"
    x-data="{ hasValue: @js($value !== null && $value !== '') }"
    x-on:switch-onboarding-view.window="$nextTick(() => hasValue = $refs.input.value.length > 0)"
    x-on:open-onboarding-modal.window="$nextTick(() => hasValue = $refs.input.value.length > 0)"
>
    <input
        type="{{ $type }}"
        wire:model.blur="{{ $model }}"
        x-ref="input"
        id="{{ $model }}"
        class="form-control"
        placeholder=" "
        @input="hasValue = $event.target.value.length > 0"
    >
    <label for="{{ $model }}" title="{{ $label }}">{{ $label }} <span class="text-danger">*</span></label>
    <button
        type="button"
        class="btn-clear-field"
        x-show="hasValue"
        x-cloak
        tabindex="-1"
        aria-label="{{ __('auth.clear_field_aria') }}"
        @click="
            $refs.input.value = '';
            hasValue = false;
            $refs.input.dispatchEvent(new Event('input', { bubbles: true }));
            $refs.input.dispatchEvent(new Event('blur', { bubbles: true }));
            $refs.input.focus();
        "
    >&times;</button>
</div>
@error($model) <span class="text-danger small">{{ $message }}</span> @enderror
