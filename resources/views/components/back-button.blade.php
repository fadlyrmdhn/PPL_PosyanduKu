@props([
    'href' => null,
    'label' => 'Kembali',
])

@php
    $fallbackHref = $href ?: url()->previous(url('/'));
@endphp

<a href="{{ $fallbackHref }}"
   @if (! $href) onclick="if (window.history.length > 1) { event.preventDefault(); window.history.back(); }" @endif
   {{ $attributes->merge(['class' => 'btn btn-light border pk-btn pk-back-btn']) }}>
    <i class="bi bi-arrow-left pk-back-arrow"></i>
    <span>{{ $slot->isNotEmpty() ? $slot : $label }}</span>
</a>
