{{-- Pie chart drawn in SVG, with its percentages; items: list of ['label' => string, 'value' => int, 'color' => string]. --}}
@props(['items', 'size' => 220])

@php
    $items = collect($items)->filter(fn (array $item): bool => $item['value'] > 0)->values();
    $total = $items->sum('value');
    $radius = $size / 2;
    // number_format, not Number::format: the intl extension is not available.
    $percent = fn (int $value): string => number_format($total ? $value / $total * 100 : 0, 1, app()->getLocale() === 'fr' ? ',' : '.', ' ').' %';
    $point = fn (float $angle, float $distance): string => round($radius + $distance * cos($angle), 2).' '.round($radius + $distance * sin($angle), 2);

    $slices = [];
    $start = -M_PI / 2;
    foreach ($items as $item) {
        $sweep = $item['value'] / max(1, $total) * 2 * M_PI;
        $end = $start + $sweep;
        $slices[] = $item + [
            'path' => $sweep >= 2 * M_PI - 0.0001
                ? null
                : 'M '.$radius.' '.$radius.' L '.$point($start, $radius).' A '.$radius.' '.$radius.' 0 '.($sweep > M_PI ? 1 : 0).' 1 '.$point($end, $radius).' Z',
            'label_at' => explode(' ', $point($start + $sweep / 2, $radius * 0.64)),
            'share' => $item['value'] / max(1, $total),
        ];
        $start = $end;
    }
@endphp

@if ($total === 0)
    <p class="py-8 text-center text-sm text-gray-500">{{ __('No report submitted yet.') }}</p>
@else
    <div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-6 sm:flex-row sm:items-start']) }}>
        <svg viewBox="0 0 {{ $size }} {{ $size }}" width="{{ $size }}" height="{{ $size }}" class="shrink-0" role="img" aria-label="{{ __('Pie chart') }}">
            @foreach ($slices as $slice)
                @if ($slice['path'])
                    <path d="{{ $slice['path'] }}" fill="{{ $slice['color'] }}" stroke="#fff" stroke-width="1.5">
                        <title>{{ $slice['label'] }} : {{ $slice['value'] }} ({{ $percent($slice['value']) }})</title>
                    </path>
                @else
                    <circle cx="{{ $radius }}" cy="{{ $radius }}" r="{{ $radius }}" fill="{{ $slice['color'] }}">
                        <title>{{ $slice['label'] }} : {{ $slice['value'] }} (100 %)</title>
                    </circle>
                @endif
            @endforeach
            @foreach ($slices as $slice)
                @if ($slice['share'] >= 0.05)
                    <text x="{{ $slice['path'] ? $slice['label_at'][0] : $radius }}" y="{{ $slice['path'] ? $slice['label_at'][1] : $radius }}"
                          text-anchor="middle" dominant-baseline="central" fill="#fff" font-size="12" font-weight="600" pointer-events="none">{{ $percent($slice['value']) }}</text>
                @endif
            @endforeach
        </svg>

        <ul class="w-full min-w-0 space-y-1.5 text-sm">
            @foreach ($slices as $slice)
                <li class="flex items-center gap-2">
                    <span class="h-3 w-3 shrink-0 rounded-sm" style="background: {{ $slice['color'] }}"></span>
                    <span class="min-w-0 flex-1 truncate text-gray-700" title="{{ $slice['label'] }}">{{ $slice['label'] }}</span>
                    <span class="tabular-nums text-gray-900">{{ $slice['value'] }}</span>
                    <span class="w-16 text-end tabular-nums text-gray-500">{{ $percent($slice['value']) }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
