@props([
    'model',
    'value',
    'label',
    'type' => 'text',
    'required' => false,
    // Expresión Alpine cruda (sin comillas propias) para x-bind:maxlength --
    // ej. "docType === 'DNI' ? 8 : 11". Puede leer cualquier variable del
    // x-data ancestro (el <form> que envuelve el campo), ya que este
    // componente vive como scope hijo de ese x-data, no uno aislado.
    'maxlengthExpr' => null,
    // JS Alpine crudo que se agrega DESPUÉS del @input nativo (hasValue) --
    // para comportamiento por-campo (filtrar caracteres, espejar el valor a
    // una variable del x-data padre, etc.) sin tener que agregar un @prop
    // nuevo por cada caso de uso. $el/$event.target son el <input> mismo.
    'extraInput' => null,
    // Expresión Alpine cruda que evalúa a true cuando el valor actual ES
    // válido -- puede usar "value" (el valor de ESTE input, espejado más
    // abajo en cada @input) y/o cualquier variable del x-data ancestro
    // (docType, password, etc.), igual que maxlengthExpr/extraInput. Si no
    // se pasa, el default es "obligatorio -> no vacío" / "opcional ->
    // siempre válido". Esto es SOLO para feedback en vivo en el cliente
    // (borde rojo + botón "Crear cuenta" deshabilitado) -- la validación
    // real sigue siendo 100% server-side (rulesFor() en AuthModal), sin
    // cambios ahí.
    'validExpr' => null,
    // Texto ya traducido (__('auth.validation....')) a mostrar cuando el
    // campo fue tocado (blur) y validExpr da inválido. Si no se pasa, ese
    // mensaje simplemente no existe y solo se muestra el error real que
    // devuelva el servidor cuando llegue.
    'errorMessage' => null,
])
@php
    $effectiveValidExpr = $validExpr ?? ($required ? "value.trim().length > 0" : 'true');
@endphp
{{--
    Floating label CUSTOM (no el ".form-floating" nativo de Bootstrap) -- estilo
    "outlined con notch" (Material): el input mantiene un border completo siempre
    visible, y el label se posiciona ABSOLUTO sobre esa línea de borde con un fondo
    igual al del modal para "cortarla" visualmente. El disparador de "arriba/chico"
    es CSS puro en la mayoría de tipos (":not(:placeholder-shown)" + ":focus-within",
    ver el bloque de estilos de auth-modal.blade.php) -- "hasValue" + la clase
    ".has-value" de acá son el respaldo para type="date" (no soporta placeholder,
    confirmado en el navegador -- por eso el label ahí SIEMPRE queda arriba/chico, comportamiento
    esperado ya que el propio datepicker muestra su placeholder "dd/mm/yyyy").

    "touched" se activa SOLO en @blur (nunca en @input) -- mientras el usuario
    sigue escribiendo no se le muestra ningún error aunque el valor sea inválido
    en ese instante; recién al salir del campo se evalúa validExpr para decidir
    si se pinta en rojo. "value" espeja el input en cada @input (fuente de verdad
    sigue siendo el <input> real, esto es solo para poder evaluar validExpr en el
    label/slot de error sin leer el DOM a mano).
--}}
<div
    class="auth-modal-floating"
    x-data="{ hasValue: @js($value !== null && $value !== ''), touched: false, value: @js($value ?? '') }"
    x-on:switch-onboarding-view.window="$nextTick(() => { hasValue = $refs.input.value.length > 0; value = $refs.input.value; })"
    x-on:open-onboarding-modal.window="$nextTick(() => { hasValue = $refs.input.value.length > 0; value = $refs.input.value; })"
    :class="{ 'has-value': hasValue, 'is-invalid': touched && !({{ $effectiveValidExpr }}) }"
>
    <input
        type="{{ $type }}"
        wire:model.blur="{{ $model }}"
        x-ref="input"
        id="{{ $model }}"
        class="form-control"
        placeholder=" "
        @if($required) required @endif
        @if($maxlengthExpr) x-bind:maxlength="{{ $maxlengthExpr }}" @endif
        @input="value = $event.target.value; hasValue = value.length > 0;{{ $extraInput ? ' ' . $extraInput . ';' : '' }}"
        @blur="touched = true"
    >
    <label for="{{ $model }}" title="{{ $label }}">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</label>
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
            value = '';
            $refs.input.dispatchEvent(new Event('input', { bubbles: true }));
            $refs.input.dispatchEvent(new Event('blur', { bubbles: true }));
            $refs.input.focus();
        "
    >&times;</button>
    {{-- Reserva de espacio para la alerta -- SIEMPRE presente (con o sin mensaje
         dentro) para que los campos de abajo nunca "salten" cuando aparece o
         desaparece un error. Ver requisito 6 del rediseño y ".auth-modal-error-slot"
         en auth-modal.blade.php. --}}
    <div class="auth-modal-error-slot">
        @if($errorMessage)
        <template x-if="touched && !({{ $effectiveValidExpr }})">
            <span class="auth-modal-error"><span class="auth-modal-error-dot"></span>{{ $errorMessage }}</span>
        </template>
        @endif
        @error($model)
            <span class="auth-modal-error"><span class="auth-modal-error-dot"></span>{{ $message }}</span>
        @enderror
    </div>
</div>
