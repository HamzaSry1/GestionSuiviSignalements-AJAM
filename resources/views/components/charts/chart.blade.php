@props(['id', 'kind', 'types', 'data'])

{{-- Chart drawn by resources/js/charts.js; the chosen type is remembered in the browser. --}}
<figure id="{{ $id }}" data-chart="{{ $kind }}" {{ $attributes->merge(['class' => 'space-y-3']) }}>
    <div class="flex justify-end print:hidden">
        <label class="flex items-center gap-2 text-xs text-gray-500">
            {{ __('Chart type') }}
            <select data-chart-type
                    class="rounded-md border-gray-300 py-1 pl-2 pr-8 rtl:pl-8 rtl:pr-2 rtl:[background-position:left_0.5rem_center] text-xs shadow-sm focus:border-green-600 focus:ring-green-600">
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <script type="application/json">@json($data)</script>
    <div data-chart-canvas class="min-h-24"></div>
</figure>
