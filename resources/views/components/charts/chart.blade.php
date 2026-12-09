@props(['id', 'kind', 'type', 'data'])

{{-- Chart drawn by resources/js/charts.js, with the type chosen in the report settings. --}}
<figure id="{{ $id }}" data-chart="{{ $kind }}" data-type="{{ $type }}" {{ $attributes }}>
    <script type="application/json">@json($data)</script>
    <div data-chart-canvas class="min-h-24"></div>
</figure>
