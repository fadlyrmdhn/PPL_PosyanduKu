@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'href' => null,
    'type' => 'button',
    'loadingText' => 'Menyimpan...',
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'pk-btn-secondary',
        'outline'   => 'pk-btn-outline',
        'ghost'     => 'pk-btn-ghost',
        'danger'    => 'pk-btn-danger',
        default     => 'pk-btn-primary',
    };

    $sizeClass = match ($size) {
        'sm' => 'pk-btn-sm',
        'lg' => 'pk-btn-lg',
        default => '',
    };

    $classes = trim("btn pk-btn {$variantClass} {$sizeClass}");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i class="bi {{ $icon }}"></i>@endif
        <span>{{ $slot }}</span>
    </a>
@else
    <button type="{{ $type }}"
            @if ($type === 'submit') data-pk-loading-text="{{ $loadingText }}" @endif
            {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i class="bi {{ $icon }}"></i>@endif
        <span class="pk-btn-label">{{ $slot }}</span>
    </button>
@endif
