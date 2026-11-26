{{-- Herozi KPI card. --}}
@props(['label', 'value', 'icon', 'color' => 'primary', 'hint' => null, 'href' => null])

<div {{ $attributes->class(['card card-h-100']) }}>
    <div class="card-body p-5">
        <div class="hstack gap-3 mb-3">
            <span class="avatar avatar-item rounded-2 bg-{{ $color }}-subtle text-{{ $color }}">
                <i class="{{ $icon }} fs-16"></i>
            </span>
            <h6 class="mb-0 fs-13 text-muted fw-medium">{{ $label }}</h6>
        </div>
        <h4 class="fw-semibold fs-4 mb-0">{{ $value }}</h4>
        @if ($hint || $href)
            <div class="fs-12 text-muted mt-1">
                @if ($href)
                    <a href="{{ $href }}" wire:navigate class="link-primary">{{ $hint ?? 'View' }} <i class="ri-arrow-right-s-line"></i></a>
                @else
                    {{ $hint }}
                @endif
            </div>
        @endif
    </div>
</div>
