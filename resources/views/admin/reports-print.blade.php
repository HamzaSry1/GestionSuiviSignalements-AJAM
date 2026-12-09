@php
    $locale = app()->getLocale();
    $dir = config("app.available_locales.$locale.dir", 'ltr');
    $chambers = $report['groups']['chamber'];
    $courts = $report['groups']['regional_court'];
    $period = $year ? __('Year :year', ['year' => $year]) : __('All years');
    $title = $settings->title ?: __('Report statistics');
    $percent = fn (int $value, int $total): string => number_format($total ? $value / $total * 100 : 0, 1, $locale === 'fr' ? ',' : '.', ' ').' %';
    $number = 0;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    @include('partials.head', ['title' => $title])
    @vite(['resources/css/app.css', 'resources/js/charts.js'])
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 13mm 16mm;

            /* Filling every margin box keeps the browser's own header and footer (date, URL) off the page. */
            @top-left {
                content: "{{ addslashes($period) }}";
                font: 8pt Figtree, Cairo, sans-serif;
                color: #6b7280;
            }

            @top-center {
                content: " ";
            }

            @top-right {
                content: "{{ now()->format('d/m/Y') }}";
                font: 8pt Figtree, Cairo, sans-serif;
                color: #6b7280;
            }

            @bottom-center {
                content: " ";
            }

            @bottom-left {
                content: "{{ addslashes(__(config('app.name'))) }} · {{ addslashes($title) }}";
                font: 8pt Figtree, Cairo, sans-serif;
                color: #6b7280;
            }

            @bottom-right {
                content: "{{ addslashes(__('Page')) }} " counter(page) " / " counter(pages);
                font: 8pt Figtree, Cairo, sans-serif;
                color: #6b7280;
            }
        }

        @page wide {
            size: A4 landscape;
        }

        html,
        body {
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-size: 10.5pt;
        }

        .sheet {
            max-width: 1080px;
            margin: 0 auto;
        }

        .wide {
            page: wide;
            break-before: page;
        }

        .keep {
            break-inside: avoid;
        }

        [data-chart-canvas] svg {
            max-width: 100% !important;
            height: auto !important;
        }

        @media screen {
            body {
                background: #e5e7eb;
                padding: 24px 0;
            }

            .sheet {
                background: #fff;
                padding: 40px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, .12);
                border-radius: 12px;
            }
        }
    </style>
</head>
<body class="font-sans text-gray-800 antialiased">
    <div class="sheet">
        {{-- Toolbar, on screen only. --}}
        <div class="mb-6 flex items-center justify-between gap-4 print:hidden">
            <a href="{{ route('admin.reports', array_filter(['year' => $year])) }}" class="text-sm text-gray-600 underline hover:text-gray-900">{{ __('Back to the statistics') }}</a>
            <button type="button" onclick="window.print()" class="inline-flex items-center rounded-md bg-green-800 px-4 py-2 text-sm font-semibold text-white hover:bg-green-900">{{ __('Save as PDF') }}</button>
        </div>
        <p class="mb-6 rounded-md bg-amber-50 p-3 text-xs text-amber-800 ring-1 ring-amber-600/20 print:hidden">{{ __('In the print window, choose « Save as PDF » as the destination.') }}</p>

        {{-- Heading band. --}}
        <header class="keep overflow-hidden rounded-2xl text-white" style="background: linear-gradient(135deg, #123a26 0%, #1f5135 55%, #2f6f4a 100%)">
            <div class="flex items-center gap-5 p-7">
                <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-white p-1.5 shadow">
                    <x-application-logo class="h-full w-full" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold uppercase tracking-widest text-green-100">{{ __(config('app.name')) }}</p>
                    <h1 class="mt-1 text-2xl font-bold leading-tight">{{ $title }}</h1>
                    <p class="mt-2 text-sm leading-relaxed text-green-50 whitespace-pre-line">{{ $settings->description ?: __('Breakdown of the reports submitted by the chambers and the regional courts of accounts, and of the outcome proposed for them.') }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-x-8 gap-y-1 bg-black/20 px-7 py-3 text-xs text-green-50">
                <span><span class="font-semibold text-white">{{ __('Period') }} :</span> {{ $period }}</span>
                <span><span class="font-semibold text-white">{{ __('Generated on') }} :</span> {{ now()->format('d/m/Y H:i') }}</span>
            </div>
        </header>

        <script type="application/json" data-chart-messages>@json(['empty' => __('No report submitted yet.'), 'total' => __('Total')])</script>

        <main class="mt-6 space-y-6" data-chart-palette="{{ json_encode($settings->colors()) }}">
            @if ($settings->exports('kpis'))
                <section class="keep grid grid-cols-3 gap-4">
                    @foreach ([
                        [__('Submitted reports'), $report['total'], '#1f5135'],
                        [__('Reports from the chambers'), $chambers['total'], '#2563eb'],
                        [__('Reports from the regional courts'), $courts['total'], '#d97706'],
                    ] as [$label, $value, $accent])
                        <div class="rounded-xl border border-gray-200 p-4" style="border-inline-start: 4px solid {{ $accent }}">
                            <p class="text-xs text-gray-500">{{ $label }}</p>
                            <p class="mt-1 text-3xl font-bold tabular-nums text-gray-900">{{ $value }}</p>
                        </div>
                    @endforeach
                </section>
            @endif

            {{-- Number of reports per unit. --}}
            @foreach ([$chambers, $courts] as $group)
                @php
                    $section = 'share-'.$group['type']->value;
                @endphp
                @continue(! $settings->exports($section))
                <section class="keep rounded-xl border border-gray-200 p-5">
                    <h2 class="mb-4 flex items-center gap-3 text-base font-bold text-gray-900">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-green-800 text-xs text-white">{{ ++$number }}</span>
                        {{ $group['type']->value === 'chamber' ? __('Breakdown of reports by chamber') : __('Breakdown of reports by regional court') }}
                    </h2>
                    <div class="grid grid-cols-2 items-center gap-6">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="bg-gray-50 text-gray-600">
                                    <th class="px-2 py-1.5 text-start font-semibold">{{ $group['type']->singularLabel() }}</th>
                                    <th class="px-2 py-1.5 text-end font-semibold">{{ __('Reports') }}</th>
                                    <th class="px-2 py-1.5 text-end font-semibold">%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($group['units'] as $index => $row)
                                    <tr class="{{ $row['reports'] ? '' : 'text-gray-400' }}">
                                        <td class="px-2 py-1"><span class="inline-block h-2 w-2 rounded-sm me-1.5" data-swatch="{{ $index }}"></span>{{ $row['unit']->name }}</td>
                                        <td class="px-2 py-1 text-end tabular-nums {{ $row['reports'] ? 'font-semibold text-gray-900' : '' }}">{{ $row['reports'] }}</td>
                                        <td class="whitespace-nowrap px-2 py-1 text-end tabular-nums"><span dir="ltr">{{ $percent($row['reports'], $group['total']) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="border-t-2 border-gray-300 font-bold text-gray-900">
                                    <td class="px-2 py-1.5">{{ __('Total') }}</td>
                                    <td class="px-2 py-1.5 text-end tabular-nums">{{ $group['total'] }}</td>
                                    <td class="px-2 py-1.5 text-end tabular-nums"><span dir="ltr">{{ $group['total'] ? '100 %' : '' }}</span></td>
                                </tr>
                            </tfoot>
                        </table>
                        <x-charts.chart :id="$section" kind="share" :type="$settings->chartType($section)"
                            :data="['title' => $settings->chartTitle($section), 'items' => $group['units']->map(fn (array $row): array => ['label' => $row['unit']->name, 'value' => $row['reports']])->all()]" />
                    </div>
                </section>
            @endforeach

            {{-- Outcome proposed for the reports, on landscape pages. --}}
            @foreach ([$chambers, $courts] as $group)
                @php
                    $section = 'outcomes-'.$group['type']->value;
                    $outcomes = array_keys($group['outcomes']);
                    $rows = $group['units']->filter(fn (array $row): bool => $row['outcomes'] !== [])->sortByDesc(fn (array $row): int => array_sum($row['outcomes']))->values();
                @endphp
                @continue(! $settings->exports($section))
                <section class="wide space-y-4">
                    <h2 class="flex items-center gap-3 text-base font-bold text-gray-900">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-green-800 text-xs text-white">{{ ++$number }}</span>
                        {{ $group['type']->value === 'chamber' ? __('Proposed outcomes by chamber') : __('Proposed outcomes by regional court') }}
                    </h2>
                    @if ($outcomes === [])
                        <p class="rounded-xl border border-gray-200 py-8 text-center text-sm text-gray-500">{{ __('No report submitted yet.') }}</p>
                    @else
                        <div class="keep rounded-xl border border-gray-200 p-4">
                            <x-charts.chart :id="$section" kind="grouped" :type="$settings->chartType($section)"
                                :data="[
                                    'title' => $settings->chartTitle($section),
                                    'color' => $settings->outcome_color,
                                    'series' => array_map(fn (string $outcome): array => ['key' => $outcome, 'label' => $outcome], $outcomes),
                                    'groups' => $rows->map(fn (array $row): array => ['label' => $row['unit']->name, 'values' => (object) $row['outcomes']])->all(),
                                ]" />
                        </div>
                        <div class="keep overflow-hidden rounded-xl border border-gray-200">
                            <table class="w-full text-[9px]">
                                <thead class="bg-gray-50 align-bottom text-gray-600">
                                    <tr>
                                        <th class="px-2 py-2 text-start font-semibold">{{ $group['type']->singularLabel() }}</th>
                                        @foreach ($outcomes as $outcome)
                                            <th class="px-1 py-2 text-center font-semibold leading-tight" dir="rtl">{{ $outcome }}</th>
                                        @endforeach
                                        <th class="px-2 py-2 text-end font-bold text-gray-800">{{ __('Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($rows as $row)
                                        <tr>
                                            <td class="whitespace-nowrap px-2 py-1 font-medium">{{ $row['unit']->name }}</td>
                                            @foreach ($outcomes as $outcome)
                                                <td class="px-1 py-1 text-center tabular-nums {{ ($row['outcomes'][$outcome] ?? 0) ? 'text-gray-900' : 'text-gray-300' }}">{{ $row['outcomes'][$outcome] ?? 0 }}</td>
                                            @endforeach
                                            <td class="px-2 py-1 text-end font-bold tabular-nums">{{ array_sum($row['outcomes']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="border-t-2 border-gray-300 bg-gray-50 font-bold text-gray-900">
                                        <td class="px-2 py-1.5">{{ __('Total') }}</td>
                                        @foreach ($group['outcomes'] as $count)
                                            <td class="px-1 py-1.5 text-center tabular-nums">{{ $count }}</td>
                                        @endforeach
                                        <td class="px-2 py-1.5 text-end tabular-nums">{{ array_sum($group['outcomes']) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @endif
                </section>
            @endforeach
        </main>
    </div>

    @if (request()->boolean('autoprint'))
        <script>
            window.addEventListener('load', () => setTimeout(() => window.print(), 400));
        </script>
    @endif
</body>
</html>
