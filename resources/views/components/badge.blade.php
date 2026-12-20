@props([
    'variant' => 'violet',
    'icon' => null,
])

@php
    $cls = match ($variant) {
        'success' => 'success',
        'warning', 'warm' => 'warm',
        'danger' => 'danger',
        'boy' => 'boy',
        'girl' => 'girl',
        'neutral' => 'neutral',
        default => 'teal',
    };
@endphp

<span {{ $attributes->merge(['class' => "pk-badge {$cls}"]) }}>
    @if ($icon)<i class="bi {{ $icon }}"></i>@endif
    {{ $slot }}
</span>
