{{--
    Grouped bar chart drawn in SVG.
    groups: list of ['label' => string, 'values' => array<series key, int>], drawn in the given order;
    series: list of ['key' => string, 'label' => string, 'color' => string], one bar per series in each group.
--}}
@props(['groups', 'series', 'targetWidth' => 1120, 'plotHeight' => 260])

@php
    $groups = collect($groups)->values();
    $series = collect($series)->values();
    $max = max(1, $groups->flatMap(fn (array $group): array => array_values($group['values']))->max() ?? 1);

    // A "nice" top of the axis (1, 2 or 5 times a power of ten) split in steps.
    $magnitude = 10 ** floor(log10($max));
    $step = collect([1, 2, 5, 10])->map(fn (int $f): float => $f * $magnitude / 5)->first(fn (float $s): bool => $max / $s <= 6) ?? $magnitude;
    $step = max(1, (int) ceil($step));
    $axisMax = (int) (ceil($max / $step) * $step);

    $left = 44;
    $top = 16;
    $labelHeight = 52;
    $groupGap = 24;
    $barCount = max(1, $series->count());
    $barWidth = (int) max(6, min(22, floor((($targetWidth - $left) / max(1, $groups->count()) - $groupGap) / $barCount)));
    $groupWidth = $barCount * $barWidth + $groupGap;
    $width = $left + $groups->count() * $groupWidth + 8;
    $height = $top + $plotHeight + $labelHeight;
    $y = fn (int|float $value): float => round($top + $plotHeight - $value / $axisMax * $plotHeight, 2);
@endphp

@if ($groups->isEmpty() || $series->isEmpty())
    <p class="py-8 text-center text-sm text-gray-500">{{ __('No report submitted yet.') }}</p>
@else
    <div {{ $attributes->merge(['class' => 'space-y-4']) }}>
        <div class="overflow-x-auto" dir="ltr">
            <svg viewBox="0 0 {{ $width }} {{ $height }}" width="{{ $width }}" height="{{ $height }}" class="max-w-none" role="img" aria-label="{{ __('Grouped bar chart') }}">
                @for ($tick = 0; $tick <= $axisMax; $tick += $step)
                    <line x1="{{ $left }}" x2="{{ $width - 8 }}" y1="{{ $y($tick) }}" y2="{{ $y($tick) }}" stroke="{{ $tick === 0 ? '#9ca3af' : '#e5e7eb' }}" stroke-width="1" />
                    <text x="{{ $left - 8 }}" y="{{ $y($tick) }}" text-anchor="end" dominant-baseline="central" font-size="11" fill="#6b7280">{{ $tick }}</text>
                @endfor

                @foreach ($groups as $g => $group)
                    @php($x0 = $left + $g * $groupWidth + $groupGap / 2)
                    @foreach ($series as $s => $serie)
                        @php($value = $group['values'][$serie['key']] ?? 0)
                        @if ($value > 0)
                            <rect x="{{ $x0 + $s * $barWidth }}" y="{{ $y($value) }}" width="{{ $barWidth - 1 }}" height="{{ round($value / $axisMax * $plotHeight, 2) }}" rx="1.5" fill="{{ $serie['color'] }}">
                                <title>{{ $group['label'] }} · {{ $serie['label'] }} : {{ $value }}</title>
                            </rect>
                            @if ($barWidth >= 14)
                                <text x="{{ $x0 + $s * $barWidth + ($barWidth - 1) / 2 }}" y="{{ $y($value) - 4 }}" text-anchor="middle" font-size="10" fill="#374151">{{ $value }}</text>
                            @endif
                        @endif
                    @endforeach
                    <foreignObject x="{{ $x0 - $groupGap / 2 + 2 }}" y="{{ $top + $plotHeight + 6 }}" width="{{ $groupWidth - 4 }}" height="{{ $labelHeight - 6 }}">
                        <div xmlns="http://www.w3.org/1999/xhtml" class="text-center text-[11px] leading-tight text-gray-700" title="{{ $group['label'] }}">{{ $group['label'] }}</div>
                    </foreignObject>
                @endforeach
            </svg>
        </div>

        <ul class="flex flex-wrap gap-x-5 gap-y-1.5 text-xs text-gray-700">
            @foreach ($series as $serie)
                <li class="flex items-center gap-1.5">
                    <span class="h-3 w-3 shrink-0 rounded-sm" style="background: {{ $serie['color'] }}"></span>
                    <span dir="auto">{{ $serie['label'] }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
