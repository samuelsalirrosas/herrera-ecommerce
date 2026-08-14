@props(['model', 'options', 'label' => null, 'width' => '170px'])

<div
    x-data="{
        open: false,
        options: {{ json_encode($options) }},
        selected: @entangle($model).live
    }"
    x-on:click.outside="open = false"
    class="d-flex align-items-center"
>
    @if($label)
    <span class="text-muted small me-2 text-nowrap mb-0">{{ $label }}</span>
    @endif

    <div class="position-relative" style="width: {{ $width }};">
        <button
            type="button"
            class="herrera-select w-100 d-flex align-items-center justify-content-between gap-2"
            :class="open ? 'is-open' : ''"
            @click="open = !open"
        >
            <span x-text="options[selected]"></span>
            <span class="material-symbols-rounded material-symbols-filled" style="font-size: 0.9rem; transition: transform 0.15s ease;" :style="open ? 'transform: rotate(180deg)' : ''">keyboard_arrow_down</span>
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition.origin.top
            style="display: none;"
            class="herrera-dropdown-menu position-absolute"
        >
            <template x-for="(optionLabel, value) in options" :key="value">
                <button
                    type="button"
                    class="herrera-dropdown-item"
                    :class="selected === value ? 'is-active' : ''"
                    x-text="optionLabel"
                    @click="selected = value; open = false"
                ></button>
            </template>
        </div>
    </div>
</div>
