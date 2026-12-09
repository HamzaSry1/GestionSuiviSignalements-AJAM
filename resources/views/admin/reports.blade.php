<x-app-layout :title="__('Report statistics')">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Report statistics') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('Built from the latest submitted version of each spreadsheet: one report is one filled row below the header row.') }}</p>
            </div>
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
        </div>
    </x-slot>

    @php
        $palette = ['#1f5135', '#2563eb', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#4f46e5', '#0d9488', '#a16207', '#64748b', '#be123c', '#15803d', '#9333ea'];
        $color = fn (int $index): string => $palette[$index % count($palette)];
        $chambers = $report['groups']['chamber'];
        $courts = $report['groups']['regional_court'];
        $kpis = [
            ['label' => __('Submitted reports'), 'value' => $report['total']],
            ['label' => __('Reports from the chambers'), 'value' => $chambers['total']],
            ['label' => __('Reports from the regional courts'), 'value' => $courts['total']],
        ];
    @endphp

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                @foreach ($kpis as $kpi)
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <dt class="text-sm text-gray-500">{{ $kpi['label'] }}</dt>
                        <dd class="mt-2 text-2xl font-semibold text-gray-900 tabular-nums">{{ $kpi['value'] }}</dd>
                    </div>
                @endforeach
            </dl>

            @if ($report['unassigned'] || $report['without_outcome_column'])
                <div class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-600/20 space-y-1">
                    @if ($report['unassigned'])
                        <p>{{ __(':count reports come from users without a chamber or regional court and are not shown below.', ['count' => $report['unassigned']]) }}</p>
                    @endif
                    @if ($report['without_outcome_column'])
                        <p>{{ __(':count submitted spreadsheets have no column ":column", so they are left out of section 2.', ['count' => $report['without_outcome_column'], 'column' => \App\Services\ReportStatisticsService::OUTCOME_HEADER]) }}</p>
                    @endif
                </div>
            @endif

            {{-- Section 1: number of reports per unit. --}}
            <section class="space-y-4">
                <h3 class="text-lg font-semibold text-gray-900">1. {{ __('Breakdown of reports') }}</h3>
                <div class="grid gap-6 lg:grid-cols-2">
                    @foreach ([$chambers, $courts] as $group)
                        @php
                            $units = $group['units'];
                            $share = fn (int $value): string => number_format($group['total'] ? $value / $group['total'] * 100 : 0, 1, app()->getLocale() === 'fr' ? ',' : '.', ' ').' %';
                        @endphp
                        <article class="bg-white shadow-sm rounded-lg p-6 space-y-6">
                            <h4 class="font-medium text-gray-900">{{ $group['type']->value === 'chamber' ? __('Breakdown of reports by chamber') : __('Breakdown of reports by regional court') }}</h4>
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
                                                <span class="inline-block h-2.5 w-2.5 rounded-sm me-2" style="background: {{ $color($index) }}"></span>{{ $row['unit']->name }}
                                            </td>
                                            <td class="py-1.5 text-end tabular-nums {{ $row['reports'] ? 'text-gray-900' : 'text-gray-400' }}">{{ $row['reports'] }}</td>
                                            <td class="py-1.5 text-end tabular-nums text-gray-500">{{ $share($row['reports']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-t border-gray-200 font-semibold text-gray-900">
                                    <tr>
                                        <td class="pt-2">{{ __('Total') }}</td>
                                        <td class="pt-2 text-end tabular-nums">{{ $group['total'] }}</td>
                                        <td class="pt-2 text-end tabular-nums">{{ $group['total'] ? '100 %' : '' }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                            <x-charts.pie-chart :items="$units->map(fn (array $row, int $index): array => ['label' => $row['unit']->name, 'value' => $row['reports'], 'color' => $color($index)])" />
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- Section 2: outcome proposed for the reports, per unit. --}}
            <section class="space-y-4">
                <h3 class="text-lg font-semibold text-gray-900">2. {{ __('Breakdown by proposed outcome') }} <span class="font-normal text-gray-500" dir="rtl">« {{ \App\Services\ReportStatisticsService::OUTCOME_HEADER }} »</span></h3>
                @foreach ([$chambers, $courts] as $group)
                    @php
                        $outcomes = array_keys($group['outcomes']);
                        $series = collect($outcomes)->map(fn (string $outcome, int $index): array => ['key' => $outcome, 'label' => $outcome, 'color' => $color($index)]);
                        $rows = $group['units']->sortByDesc(fn (array $row): int => array_sum($row['outcomes']))->values();
                    @endphp
                    <article class="bg-white shadow-sm rounded-lg p-6 space-y-6">
                        <h4 class="font-medium text-gray-900">{{ $group['type']->value === 'chamber' ? __('Proposed outcomes by chamber') : __('Proposed outcomes by regional court') }}</h4>
                        @if ($outcomes === [])
                            <p class="py-6 text-center text-sm text-gray-500">{{ __('No report submitted yet.') }}</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-gray-500 border-b border-gray-100 align-bottom">
                                        <tr>
                                            <th class="sticky start-0 bg-white text-start font-medium pb-2 pe-4">{{ $group['type']->singularLabel() }}</th>
                                            @foreach ($series as $serie)
                                                <th class="px-2 pb-2 font-medium text-center" dir="rtl">
                                                    <span class="block mx-auto mb-1 h-2 w-6 rounded-sm" style="background: {{ $serie['color'] }}"></span>
                                                    <span class="block min-w-24 max-w-36 text-xs leading-snug">{{ $serie['label'] }}</span>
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

                            <x-charts.grouped-bar-chart
                                :series="$series"
                                :groups="$rows->filter(fn (array $row): bool => $row['outcomes'] !== [])->map(fn (array $row): array => ['label' => $row['unit']->name, 'values' => $row['outcomes']])" />
                        @endif
                    </article>
                @endforeach
            </section>
        </div>
    </div>
</x-app-layout>
