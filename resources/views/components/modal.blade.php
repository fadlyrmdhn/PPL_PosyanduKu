@props([
    'id',
    'title' => 'Konfirmasi',
    'size' => '',
])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered {{ $size }}">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
            <div class="modal-header border-bottom" style="border-color: var(--pk-line) !important;">
                <h6 class="modal-title fw-bold mb-0" id="{{ $id }}Label">{{ $title }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="modal-footer border-top" style="border-color: var(--pk-line) !important;">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
