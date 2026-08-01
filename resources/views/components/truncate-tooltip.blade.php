@props(['text'])

<div
    x-data="{
        show: false,
        truncated: false,
        top: 0,
        left: 0,
        placement: 'top',
        showTimer: null,
        checkTruncated() {
            this.truncated = this.$refs.truncText.scrollHeight > this.$refs.truncText.clientHeight + 1;
        },
        openWithDelay() {
            if (!this.truncated) return;
            clearTimeout(this.showTimer);
            this.showTimer = setTimeout(() => {
                // Posición final calculada ANTES de mostrar. El tooltip vive siempre
                // en el DOM (oculto con opacity, no display:none), asi que ya se puede
                // medir su alto real para este texto puntual -- sin eso, el top de
                // 'top' dependia de un transform:translateY(-100%) aplicado en un paso
                // posterior a que x-show empezara su transición, y ese desfase era
                // el salto de abajo hacia arriba que se veía.
                const rect = this.$refs.truncText.getBoundingClientRect();
                const ttHeight = this.$refs.tooltip.offsetHeight;
                this.placement = rect.top > (ttHeight + 16) ? 'top' : 'bottom';
                this.left = rect.left;
                this.top = this.placement === 'top' ? (rect.top - ttHeight - 8) : (rect.bottom + 8);
                this.show = true;
            }, 350);
        },
        closeNow() {
            clearTimeout(this.showTimer);
            this.show = false;
        }
    }"
    x-init="checkTruncated(); window.addEventListener('resize', checkTruncated.bind(this))"
    @mouseenter="openWithDelay()"
    @mouseleave="closeNow()"
>
    <h6 x-ref="truncText" {{ $attributes }}>{{ $text }}</h6>

    {{-- Teletransportado a <body>: si se queda dentro de la card, el overflow:hidden
         de .product-card-ui lo recorta. Sin x-show/x-cloak a propósito: se mantiene
         siempre en flujo (así se puede medir su alto real antes de mostrarlo) y su
         visibilidad es puramente opacity + pointer-events, ya invisible desde el
         primer byte de HTML gracias al style estático (sin depender de que Alpine
         hidrate para ocultarlo). --}}
    <template x-teleport="body">
        <div
            x-ref="tooltip"
            :style="{ top: top + 'px', left: left + 'px', opacity: show ? 1 : 0 }"
            style="position: fixed; z-index: 1000; opacity: 0; pointer-events: none; transition: opacity 0.15s ease;"
            class="truncate-tooltip"
            :class="placement === 'top' ? 'is-top' : 'is-bottom'"
        >
            {{ $text }}
            <span class="truncate-tooltip-arrow"></span>
        </div>
    </template>
</div>
