@props([
    'type' => 'success',
    'message' => null,
])

@if ($message)
    @php
        $isError = $type === 'error' || $type === 'danger';
        $icon = $isError ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill';
    @endphp
    <div class="alert {{ $isError ? 'alert-danger' : 'alert-success' }} shadow-sm mb-3" role="alert">
        <i class="bi {{ $icon }}"></i>
        <span class="flex-grow-1">{{ $message }}</span>
        <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif
