@props(['hover' => true])

<div class="table-responsive">
    <table {{ $attributes->merge(['class' => 'table mb-0'.($hover ? ' table-hover' : '')]) }}>
        @isset($head)
            <thead>{{ $head }}</thead>
        @endisset
        <tbody>{{ $slot }}</tbody>
        @isset($foot)
            <tfoot>{{ $foot }}</tfoot>
        @endisset
    </table>
</div>
