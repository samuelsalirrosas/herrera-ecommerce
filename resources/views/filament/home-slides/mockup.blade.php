{{-- Mockup en vivo: ubica al admin dentro del formulario (ilustra que estos
     campos son del SLIDER (hero) de la Home y no de otras secciones visuales
     que la Home pueda tener a futuro) y refleja en tiempo real lo que se va
     llenando en el formulario, para que no tenga que guardar para ver el
     resultado aproximado. --}}
@php
    $titleLine1 = trim((string) ($titleLine1 ?? ''));
    $titleLine2 = trim((string) ($titleLine2 ?? ''));
    $description = trim((string) ($description ?? ''));
    $button1Label = trim((string) ($button1Label ?? ''));
    $button2Label = trim((string) ($button2Label ?? ''));
    $hasTitle = $titleLine1 !== '' || $titleLine2 !== '';
@endphp
<div style="border: 1px solid rgb(228 228 231); border-radius: 0.5rem; overflow: hidden; background: rgb(250 250 250);">
    <div style="display: flex; align-items: center; gap: 0.375rem; padding: 0.5rem 0.75rem; background: rgb(244 244 245); border-bottom: 1px solid rgb(228 228 231);">
        <span style="width: 0.5rem; height: 0.5rem; border-radius: 9999px; background: rgb(212 212 216);"></span>
        <span style="width: 0.5rem; height: 0.5rem; border-radius: 9999px; background: rgb(212 212 216);"></span>
        <span style="width: 0.5rem; height: 0.5rem; border-radius: 9999px; background: rgb(212 212 216);"></span>
        <span style="margin-left: 0.5rem; font-size: 0.6875rem; color: rgb(113 113 122);">herrera.pe</span>
    </div>

    <div style="position: relative; height: 9rem; display: flex; align-items: center; padding: 0 1.25rem; overflow: hidden;
        @if ($backgroundUrl ?? null)
            background-image: url('{{ $backgroundUrl }}'); background-size: cover; background-position: center;
        @else
            background: linear-gradient(135deg, rgb(41 37 36), rgb(68 64 60));
        @endif
    ">
        <div style="position: absolute; inset: 0; background: linear-gradient(90deg, rgba(0,0,0,0.45), rgba(0,0,0,0.15)); pointer-events: none;"></div>

        <span style="position: absolute; z-index: 1; left: 0.4rem; top: 50%; transform: translateY(-50%); flex-shrink: 0; width: 1.1rem; height: 1.1rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,0.25); color: rgba(255,255,255,0.9); font-size: 0.625rem; line-height: 1;">&lsaquo;</span>

        <span style="position: absolute; z-index: 1; right: 0.4rem; top: 50%; transform: translateY(-50%); flex-shrink: 0; width: 1.1rem; height: 1.1rem; border-radius: 9999px; display: flex; align-items: center; justify-content: center; background: rgba(255,255,255,0.25); color: rgba(255,255,255,0.9); font-size: 0.625rem; line-height: 1;">&rsaquo;</span>

        <div style="position: relative; flex: 1; max-width: 55%;">
                @if ($hasTitle)
                    <div style="font-size: 0.7rem; font-weight: 600; line-height: 1.25; color: rgba(255,255,255,0.9); overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; margin-bottom: 0.35rem;">
                        {{ $titleLine1 }}
                        @if ($titleLine2 !== '')
                            <span style="color: rgb(251 191 36);">{{ $titleLine2 }}</span>
                        @endif
                    </div>
                @else
                    <div style="width: 65%; height: 0.55rem; border-radius: 0.15rem; background: rgba(255,255,255,0.85); margin-bottom: 0.35rem;"></div>
                    <div style="width: 40%; height: 0.55rem; border-radius: 0.15rem; background: rgb(251 191 36); margin-bottom: 0.5rem;"></div>
                @endif

                @if ($description !== '')
                    <div style="font-size: 0.5625rem; line-height: 1.3; color: rgba(255,255,255,0.75); overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; margin-bottom: 0.55rem;">
                        {{ $description }}
                    </div>
                @else
                    <div style="width: 85%; height: 0.3rem; border-radius: 0.15rem; background: rgba(255,255,255,0.45); margin-bottom: 0.2rem;"></div>
                    <div style="width: 70%; height: 0.3rem; border-radius: 0.15rem; background: rgba(255,255,255,0.45); margin-bottom: 0.55rem;"></div>
                @endif

                <div style="display: flex; gap: 0.4rem; align-items: center;">
                    @if ($button1Label !== '')
                        <div style="max-width: 5.5rem; padding: 0.2rem 0.5rem; border-radius: 9999px; background: rgb(251 191 36); font-size: 0.5rem; font-weight: 600; color: rgb(41 37 36); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $button1Label }}</div>
                    @else
                        <div style="width: 3.5rem; height: 0.85rem; border-radius: 9999px; background: rgb(251 191 36);"></div>
                    @endif

                    @if ($button2Label !== '')
                        <div style="max-width: 5.5rem; padding: 0.2rem 0.5rem; border-radius: 9999px; border: 1px solid rgba(255,255,255,0.6); font-size: 0.5rem; font-weight: 600; color: rgba(255,255,255,0.9); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $button2Label }}</div>
                    @endif
                </div>
            </div>

            <div style="position: relative; flex: 1; display: flex; justify-content: center;">
                @if ($productImageUrl ?? null)
                    <img src="{{ $productImageUrl }}" style="width: 3.5rem; height: 3.5rem; object-fit: contain;">
                @else
                    <div style="width: 3.5rem; height: 3.5rem; border-radius: 0.5rem; background: rgba(255,255,255,0.15); border: 1px dashed rgba(255,255,255,0.4);"></div>
                @endif
            </div>
        </div>

        <div style="display: flex; gap: 0.3rem; align-items: center; justify-content: center; padding: 0.5rem;">
            <span style="width: 1.1rem; height: 0.2rem; border-radius: 9999px; background: rgb(251 191 36);"></span>
            <span style="width: 0.2rem; height: 0.2rem; border-radius: 9999px; background: rgb(212 212 216);"></span>
            <span style="width: 0.2rem; height: 0.2rem; border-radius: 9999px; background: rgb(212 212 216);"></span>
        </div>
    </div>
<p style="margin-top: 0.5rem; font-size: 0.8125rem; color: rgb(113 113 122);">
    Estos campos controlan un slide del <strong>carrusel principal (hero)</strong> de la Home, la zona resaltada arriba se va actualizando con lo que escribes y subes. No afecta otras secciones visuales de la Home.
</p>
