@props(['imageHeight' => '160px'])

<div class="card h-100 bg-transparent rounded-3 overflow-hidden border-0" style="box-shadow: 0 1px 4px rgba(0,0,0,0.04);">
    <div class="skeleton" style="height: {{ $imageHeight }}; border-radius: 0;"></div>
    <div class="card-body p-3">
        <div class="skeleton mb-2" style="height: 12px; width: 85%;"></div>
        <div class="skeleton mb-3" style="height: 12px; width: 45%;"></div>
        <div class="d-flex gap-2 align-items-center">
            <div class="skeleton flex-grow-1" style="height: 38px; border-radius: 50px;"></div>
            <div class="skeleton flex-shrink-0" style="height: 38px; width: 38px; border-radius: 50%;"></div>
        </div>
    </div>
</div>
