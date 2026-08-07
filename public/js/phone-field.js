// Combo de país + input de celular usado en AuthModal (registro y onboarding).
//
// El dropdown de países se posiciona con "position: fixed" (ver CSS en
// auth-modal.blade.php) calculado en JS a partir de getBoundingClientRect()
// del botón trigger -- así queda fuera del flujo normal del documento y NO
// empuja/agranda el modal (que tiene overflow-y:auto), sin necesidad de un
// teleport real: si el nodo se moviera físicamente fuera del árbol del
// componente Livewire (ej. con x-teleport a <body>), $wire dejaría de
// resolver desde los botones de opción -- mismo problema ya documentado en
// auth-modal.blade.php para el <style> del modal. Con position:fixed el
// nodo se queda donde está en el DOM (sigue siendo hijo del componente
// Livewire), solo cambia su posición visual.
document.addEventListener('alpine:init', () => {
    Alpine.data('phoneField', ({ iso, dial, number, countryModel, numberModel, countries }) => ({
        open: false,
        search: '',
        iso,
        dial,
        number,
        dropStyle: {},
        // Igual que "touched" en floating-input.blade.php -- solo se activa en
        // blur, nunca mientras el usuario sigue escribiendo. Gatilla que el
        // mensaje de "número no válido" se muestre (ver showError abajo).
        touched: false,

        // El onboarding puede prellenarse DESPUÉS del primer render (ej. "Proceder
        // al pago" desde el carrito con un usuario que ya tenía país/celular
        // guardados, o el prefill que dispara switch-onboarding-view tras login) --
        // en esos casos $wire.obPhoneCountryCode/obCelular sí quedan actualizados,
        // pero iso/dial/number acá son estado LOCAL de Alpine (a propósito, para
        // que el botón cambie al toque sin esperar un viaje al servidor cuando el
        // usuario mismo elige un país) que Alpine nunca vuelve a inicializar en un
        // morph. Sin este re-sync explícito el combo se quedaba pegado en el país
        // por defecto aunque el usuario ya tuviera otro guardado.
        resync() {
            const newDial = this.$wire.get(countryModel);
            const newNumber = this.$wire.get(numberModel);
            const match = (countries || []).find((c) => c.dial === newDial);

            this.iso = match ? match.iso.toLowerCase() : this.iso;
            this.dial = newDial || this.dial;
            this.number = newNumber ?? this.number;
        },

        get placeholder() {
            const examples = window.PHONE_NUMBER_EXAMPLES || {};

            return examples[this.iso.toUpperCase()] || '987654321';
        },

        // null = todavía no hay suficientes dígitos para opinar (no marcar
        // error mientras el usuario recién empieza a escribir).
        get isValid() {
            if (!this.number || this.number.length < 4) {
                return null;
            }

            if (!window.libphonenumber) {
                return null;
            }

            try {
                return window.libphonenumber.isValidPhoneNumber(this.dial + this.number);
            } catch (e) {
                return null;
            }
        },

        // Separado en 2 getters (en vez de un solo "showError" con un mensaje
        // genérico) para poder mostrar "el celular es obligatorio" cuando está
        // vacío vs. "el número no es válido" cuando sí escribió algo pero no
        // pasa la validación de libphonenumber -- mismo criterio que ya
        // distingue el backend (rulesFor()) entre esos 2 casos.
        get showRequiredError() {
            return this.touched && this.number.trim() === '';
        },

        get showInvalidError() {
            return this.touched && this.number.trim() !== '' && this.isValid === false;
        },

        get showError() {
            return this.showRequiredError || this.showInvalidError;
        },

        matchesSearch(name) {
            if (!this.search.trim()) {
                return true;
            }

            // Sin tildes de ambos lados -- "Perú"/"México" deben encontrarse
            // buscando "peru"/"mexico" sin acento, lo más común al tipear.
            const normalize = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

            return normalize(name).includes(normalize(this.search.trim()));
        },

        selectCountry(newIso, newDial) {
            this.iso = newIso;
            this.dial = newDial;
            this.open = false;
            this.search = '';
            this.$wire.set(countryModel, newDial);
        },

        toggleOpen() {
            if (this.open) {
                this.open = false;

                return;
            }

            this.position();
            this.open = true;
            // preventScroll: sin esto, el navegador hace scroll del contenedor
            // (el modal) para "traer a la vista" el buscador según su posición en
            // el flujo del documento -- ignora que está posicionado con
            // position:fixed -- y ese scroll del modal dispara "auth-modal-scrolled"
            // (ver auth-modal.blade.php), que cierra el dropdown apenas se abre
            // (confirmado con Playwright: open volvía a false de inmediato).
            this.$nextTick(() => this.$refs.search && this.$refs.search.focus({ preventScroll: true }));
        },

        // Calcula si el dropdown abre hacia abajo (default) o hacia arriba,
        // según el espacio real disponible en el viewport en ese momento --
        // el modal puede estar scrolleado a cualquier punto, así que esto se
        // recalcula cada vez que se abre, no una sola vez al cargar.
        position() {
            const rect = this.$refs.trigger.getBoundingClientRect();
            const estimatedHeight = 210; // buscador + 3 filas + paddings, ver CSS
            const spaceBelow = window.innerHeight - rect.bottom;
            const spaceAbove = rect.top;
            const openUp = spaceBelow < estimatedHeight && spaceAbove > spaceBelow;

            this.dropStyle = {
                left: rect.left + 'px',
                width: Math.max(rect.width, 260) + 'px',
                top: openUp ? 'auto' : (rect.bottom + 4) + 'px',
                bottom: openUp ? (window.innerHeight - rect.top + 4) + 'px' : 'auto',
            };
        },
    }));
});
