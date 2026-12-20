@props([
    'label',
    'value',
    'icon' => 'bi-bar-chart',
    'tone' => 'violet',
    'subtitle' => null,
    'href' => null,
    'badge' => null,
    'badgeVariant' => 'violet',
])

@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'pk-stat-card']) }}>
    <div class="d-flex align-items-start justify-content-between gap-3">
        <div class="min-w-0">
            <div class="text-muted small fw-semibold mb-1">{{ $label }}</div>
            <div class="pk-stat-value tabular-nums">{{ $value }}</div>
        </div>
        <span class="pk-stat-ico {{ $tone }}">
            <i class="bi {{ $icon }}"></i>
        </span>
    </div>
    @if ($subtitle || $badge)
        <div class="d-flex align-items-center justify-content-between gap-2 mt-3 pt-2 border-top" style="border-color: var(--pk-line) !important;">
            @if ($subtitle)
                <span class="text-muted small">{{ $subtitle }}</span>
            @endif
            @if ($badge)
                <x-badge :variant="$badgeVariant">{{ $badge }}</x-badge>
            @endif
        </div>
    @endif
</{{ $tag }}>
