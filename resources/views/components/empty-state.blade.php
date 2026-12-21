@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum ada data.',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'empty']) }}>
    <i class="bi {{ $icon }}"></i>
    <div class="fw-semibold text-dark">{{ $title }}</div>
    @if ($description)
        <p class="text-muted small mb-0 mt-1">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-3">{{ $action }}</div>
    @endisset
    {{ $slot }}
</div>
