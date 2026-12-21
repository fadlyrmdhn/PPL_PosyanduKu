@props([
    'title' => null,
    'icon' => null,
    'flush' => false,
])

<div {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || isset($actions))
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="d-inline-flex align-items-center gap-2">
                @if ($icon)<i class="bi {{ $icon }}"></i>@endif
                <span>{{ $title }}</span>
            </span>
            @isset($actions)
                <div class="d-flex align-items-center gap-2 flex-wrap">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    @if ($flush)
        {{ $slot }}
    @else
        <div class="card-body">{{ $slot }}</div>
    @endif

    @isset($footer)
        <div class="card-footer">{{ $footer }}</div>
    @endisset
</div>
