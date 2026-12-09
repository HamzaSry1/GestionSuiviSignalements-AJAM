<x-app-layout :title="__('Report statistics')">
    @push('head')
        @vite('resources/js/charts.js')
    @endpush

    @php
        $chambers = $report['groups']['chamber'];
        $courts = $report['groups']['regional_court'];
        $kpis = [
            ['label' => __('Submitted reports'), 'value' => $report['total']],
            ['label' => __('Reports from the chambers'), 'value' => $chambers['total']],
            ['label' => __('Reports from the regional courts'), 'value' => $courts['total']],
        ];
        $period = $year ? __('Year :year', ['year' => $year]) : __('All years');
        // Blocks left out of the PDF export in the report settings are hidden when printing.
        $printClass = fn (string $section): string => $settings->exports($section) ? 'print:break-inside-avoid' : 'print:hidden';
        $cardClass = 'bg-white shadow-sm rounded-lg p-6 space-y-6 print:shadow-none print:ring-1 print:ring-gray-200';
        $number = 0;
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4 print:hidden">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Report statistics') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('Built from the latest submitted version of each spreadsheet: one report is one filled row below the header row.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <form method="GET" action="{{ route('admin.reports') }}" class="flex items-center gap-2">
                    <label for="year" class="text-sm text-gray-600">{{ __('Year') }}</label>
                    <select id="year" name="year" onchange="this.form.submit()"
                            class="rounded-md border-gray-300 py-1.5 pl-3 pr-8 rtl:pl-8 rtl:pr-3 rtl:[background-position:left_0.5rem_center] text-sm shadow-sm focus:border-green-600 focus:ring-green-600">
                        <option value="">{{ __('All years') }}</option>
                        @foreach ($report['years'] as $option)
                            <option value="{{ $option }}" @selected($option === $year)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <noscript><x-secondary-button type="submit">{{ __('Filter') }}</x-secondary-button></noscript>
                </form>
                <a href="{{ route('admin.reports.print', array_filter(['year' => $year, 'autoprint' => 1])) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    <svg class="h-4 w-4 me-2" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z"/><path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z"/></svg>
                    {{ __('Export to PDF') }}
                </a>
            </div>
        </div>

        {{-- Letterhead of the PDF export. --}}
        <div class="hidden print:flex items-center gap-4 border-b-2 border-green-800 pb-4">
            <x-application-logo class="h-16 w-16" />
            <div class="flex-1">
                <p class="text-lg font-bold text-green-900">{{ __(config('app.name')) }}</p>
                <h1 class="text-xl font-semibold text-gray-900">{{ $settings->title ?: __('Report statistics') }}</h1>
                <p class="mt-1 text-sm text-gray-700 whitespace-pre-line">{{ $settings->description ?: __('Breakdown of the reports submitted by the chambers and the regional courts of accounts, and of the outcome proposed for them.') }}</p>
                <p class="mt-1 text-sm text-gray-700">
                    <span class="font-semibold">{{ __('Period') }} :</span> {{ $period }}
                    · <span class="font-semibold">{{ __('Generated on') }} :</span> {{ now()->format('d/m/Y H:i') }}
                </p>
            </div>
        </div>
    </x-slot>

    <script type="application/json" data-chart-messages>@json(['empty' => __('No report submitted yet.'), 'total' => __('Total')])</script>

    <div class="py-10 print:py-4" data-chart-palette="{{ json_encode($settings->colors()) }}">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8 print:space-y-5">
            <dl class="grid grid-cols-1 sm:grid-cols-3 print:grid-cols-3 gap-4 {{ $printClass('kpis') }}">
                @foreach ($kpis as $kpi)
                    <div class="bg-white shadow-sm rounded-lg p-4 print:shadow-none print:ring-1 print:ring-gray-200">
                        <dt class="text-sm text-gray-500">{{ $kpi['label'] }}</dt>
                        <dd class="mt-2 text-2xl font-semibold text-gray-900 tabular-nums">{{ $kpi['value'] }}</dd>
                    </div>
                @endforeach
            </dl>

            @if ($report['unassigned'])
                <div class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-600/20 print:hidden">
                    <p>{{ __(':count reports come from users without a chamber or regional court and are not shown below.', ['count' => $report['unassigned']]) }}</p>
                </div>
            @endif

            {{-- Number of reports per unit: one block per kind of unit. --}}
            @foreach ([$chambers, $courts] as $group)
                @php
                    $units = $group['units'];
                    $share = fn (int $value): string => number_format($group['total'] ? $value / $group['total'] * 100 : 0, 1, app()->getLocale() === 'fr' ? ',' : '.', ' ').' %';
                    $section = 'share-'.$group['type']->value;
                @endphp
                <article class="{{ $cardClass }} {{ $printClass($section) }}">
                    <h3 class="text-lg font-semibold text-gray-900">{{ ++$number }}. {{ $group['type']->value === 'chamber' ? __('Breakdown of reports by chamber') : __('Breakdown of reports by regional court') }}</h3>
                    <div class="grid gap-8 lg:grid-cols-2 print:grid-cols-2 items-start">
                        <table class="w-full text-sm">
                            <thead class="text-gray-500 border-b border-gray-100">
                                <tr>
                                    <th class="text-start font-medium pb-2">{{ $group['type']->singularLabel() }}</th>
                                    <th class="text-end font-medium pb-2">{{ __('Reports') }}</th>
                                    <th class="text-end font-medium pb-2">%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @foreach ($units as $index => $row)
                                    <tr>
                                        <td class="py-1.5">
                                            <span class="inline-block h-2.5 w-2.5 rounded-sm me-2" data-swatch="{{ $index }}"></span>{{ $row['unit']->name }}
                                        </td>
                                        <td class="py-1.5 text-end tabular-nums {{ $row['reports'] ? 'text-gray-900' : 'text-gray-400' }}">{{ $row['reports'] }}</td>
                                        <td class="py-1.5 text-end tabular-nums text-gray-500"><span dir="ltr">{{ $share($row['reports']) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-gray-200 font-semibold text-gray-900">
                                <tr>
                                    <td class="pt-2">{{ __('Total') }}</td>
                                    <td class="pt-2 text-end tabular-nums">{{ $group['total'] }}</td>
                                    <td class="pt-2 text-end tabular-nums"><span dir="ltr">{{ $group['total'] ? '100 %' : '' }}</span></td>
                                </tr>
                            </tfoot>
                        </table>
                        <x-charts.chart :id="$section" kind="share" :type="$settings->chartType($section)"
                            :data="['title' => $settings->chartTitle($section), 'items' => $units->map(fn (array $row): array => ['label' => $row['unit']->name, 'value' => $row['reports']])->all()]" />
                    </div>
                </article>
            @endforeach

            {{-- Outcome proposed for the reports, per unit: one block per kind of unit. --}}
            @foreach ([$chambers, $courts] as $group)
                @php
                    $outcomes = array_keys($group['outcomes']);
                    $rows = $group['units']->sortByDesc(fn (array $row): int => array_sum($row['outcomes']))->values();
                    $section = 'outcomes-'.$group['type']->value;
                @endphp
                <article class="{{ $cardClass }} {{ $printClass($section) }}">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ ++$number }}. {{ $group['type']->value === 'chamber' ? __('Proposed outcomes by chamber') : __('Proposed outcomes by regional court') }}</h3>
                        <p class="mt-1 text-sm text-gray-500">{{ __('Breakdown by proposed outcome') }} <span dir="rtl">« {{ \App\Services\ReportStatisticsService::OUTCOME_HEADER }} »</span></p>
                    </div>
                    @if ($outcomes === [])
                        <p class="py-6 text-center text-sm text-gray-500">{{ __('No report submitted yet.') }}</p>
                    @else
                        <div class="overflow-x-auto print:overflow-visible">
                            <table class="min-w-full text-sm print:text-[10px]">
                                <thead class="text-gray-500 border-b border-gray-100 align-bottom">
                                    <tr>
                                        <th class="sticky start-0 bg-white text-start font-medium pb-2 pe-4">{{ $group['type']->singularLabel() }}</th>
                                        @foreach ($outcomes as $index => $outcome)
                                            <th class="px-2 pb-2 font-medium text-center" dir="rtl">
                                                <span class="block mx-auto mb-1 h-2 w-6 rounded-sm" data-swatch="{{ $index }}"></span>
                                                <span class="block min-w-24 max-w-36 print:min-w-0 text-xs print:text-[9px] leading-snug">{{ $outcome }}</span>
                                            </th>
                                        @endforeach
                                        <th class="ps-3 pb-2 text-end font-semibold text-gray-700">{{ __('Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    @foreach ($rows as $row)
                                        <tr>
                                            <td class="sticky start-0 bg-white py-1.5 pe-4 whitespace-nowrap">{{ $row['unit']->name }}</td>
                                            @foreach ($outcomes as $outcome)
                                                <td class="px-2 py-1.5 text-center tabular-nums {{ ($row['outcomes'][$outcome] ?? 0) ? 'text-gray-900' : 'text-gray-300' }}">{{ $row['outcomes'][$outcome] ?? 0 }}</td>
                                            @endforeach
                                            <td class="ps-3 py-1.5 text-end tabular-nums font-semibold">{{ array_sum($row['outcomes']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-t border-gray-200 font-semibold text-gray-900">
                                    <tr>
                                        <td class="sticky start-0 bg-white pt-2 pe-4">{{ __('Total') }}</td>
                                        @foreach ($group['outcomes'] as $count)
                                            <td class="px-2 pt-2 text-center tabular-nums">{{ $count }}</td>
                                        @endforeach
                                        <td class="ps-3 pt-2 text-end tabular-nums">{{ array_sum($group['outcomes']) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <x-charts.chart :id="$section" kind="grouped" :type="$settings->chartType($section)"
                            :data="[
                                'title' => $settings->chartTitle($section),
                                'color' => $settings->outcome_color,
                                'series' => array_map(fn (string $outcome): array => ['key' => $outcome, 'label' => $outcome], $outcomes),
                                'groups' => $rows->map(fn (array $row): array => ['label' => $row['unit']->name, 'values' => (object) $row['outcomes']])->all(),
                            ]" />
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</x-app-layout>
