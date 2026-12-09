@props(['points' => [], 'unit' => '', 'tone' => 'green'])

{{-- Histogramme en barres CSS d'une série temporelle du monitoring (une barre par tranche de temps). --}}
@php
    $max = max(1, ...array_column($points, 'value'));
    $colors = ['green' => 'bg-green-700/80 group-hover:bg-green-800', 'blue' => 'bg-sky-600/80 group-hover:bg-sky-700', 'amber' => 'bg-amber-500/80 group-hover:bg-amber-600'];
    $step = max(1, (int) ceil(count($points) / 8));
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col']) }}>
    <div class="flex h-28 items-end gap-0.5">
        @foreach ($points as $point)
            <div class="group relative flex h-full flex-1 items-end" title="{{ $point['label'] }} : {{ number_format($point['value'], 0, ',', ' ') }} {{ $unit }}">
                <div class="w-full rounded-t-sm transition {{ $colors[$tone] ?? $colors['green'] }}"
                     style="height: {{ $point['value'] > 0 ? max(3, $point['value'] / $max * 100) : 0 }}%"></div>
                @if ($point['value'] === 0)
                    <div class="absolute inset-x-0 bottom-0 h-px bg-gray-200"></div>
                @endif
            </div>
        @endforeach
    </div>
    <div class="mt-1.5 flex gap-0.5 text-[10px] tabular-nums text-gray-400" dir="ltr">
        @foreach ($points as $index => $point)
            <span class="flex-1 whitespace-nowrap text-center">{{ $index % $step === 0 ? $point['label'] : '' }}</span>
        @endforeach
    </div>
</div>
