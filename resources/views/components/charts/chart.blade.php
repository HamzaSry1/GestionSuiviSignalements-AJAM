@props(['id', 'kind', 'type', 'data'])

{{-- Graphique dessiné par resources/js/charts.js, avec le type choisi dans le Paramétrage. --}}
<figure id="{{ $id }}" data-chart="{{ $kind }}" data-type="{{ $type }}" {{ $attributes }}>
    <script type="application/json">@json($data)</script>
    <div data-chart-canvas class="min-h-24"></div>
</figure>
