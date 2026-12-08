<x-app-layout :title="__('Administration')">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Statistics for all spreadsheets') }}
        </h2>
    </x-slot>

    @php
        $kpis = [
            ['label' => __('Users'), 'value' => $stats['users']],
            ['label' => __('Spreadsheets'), 'value' => $stats['spreadsheets']],
            ['label' => __('Active users (last :days days)', ['days' => $activeDays]), 'value' => $stats['active_users']],
            ['label' => __('Spreadsheets per user'), 'value' => $stats['avg_per_user']],
            ['label' => __('Rows with data'), 'value' => $stats['used_rows']],
            ['label' => __('Filled cells'), 'value' => $stats['filled_cells']],
        ];
        $maxPerYear = max(1, $stats['per_year']->max('total') ?? 1);
    @endphp

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <dl class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                @foreach ($kpis as $kpi)
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <dt class="text-sm text-gray-500">{{ $kpi['label'] }}</dt>
                        <dd class="mt-2 text-2xl font-semibold text-gray-900 tabular-nums">{{ $kpi['value'] }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="font-medium text-gray-900 mb-4">{{ __('Spreadsheets per year') }}</h3>
                    @forelse ($stats['per_year'] as $row)
                        <div class="flex items-center gap-3 py-1">
                            <span class="w-12 text-sm font-medium text-gray-700 tabular-nums">{{ $row->year }}</span>
                            <div class="flex-1 h-3 rounded bg-gray-100">
                                <div class="h-3 rounded bg-indigo-600" style="width: {{ round($row->total / $maxPerYear * 100) }}%"></div>
                            </div>
                            <span class="w-8 text-end text-sm text-gray-700 tabular-nums">{{ $row->total }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('No data yet.') }}</p>
                    @endforelse
                </section>

                <section class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="font-medium text-gray-900 mb-4">{{ __('Users with the most spreadsheets') }}</h3>
                    <table class="w-full text-sm">
                        <thead class="text-gray-500">
                            <tr>
                                <th class="text-start font-medium pb-2">{{ __('Name') }}</th>
                                <th class="text-end font-medium pb-2">{{ __('Spreadsheets') }}</th>
                                <th class="text-end font-medium pb-2">{{ __('Last activity') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($stats['top_users'] as $user)
                                <tr>
                                    <td class="py-2 text-gray-900">{{ $user->name }} <span class="text-gray-400">{{ $user->email }}</span></td>
                                    <td class="py-2 text-end tabular-nums">{{ $user->spreadsheets_count }}</td>
                                    <td class="py-2 text-end text-gray-500">
                                        {{ $user->spreadsheets_max_updated_at ? \Illuminate\Support\Carbon::parse($user->spreadsheets_max_updated_at)->diffForHumans() : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            </div>

            <section class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-medium text-gray-900 mb-4">{{ __('Recently updated spreadsheets') }}</h3>
                <table class="w-full text-sm">
                    <thead class="text-gray-500">
                        <tr>
                            <th class="text-start font-medium pb-2">{{ __('Year') }}</th>
                            <th class="text-start font-medium pb-2">{{ __('Title') }}</th>
                            <th class="text-start font-medium pb-2">{{ __('Owner') }}</th>
                            <th class="text-end font-medium pb-2">{{ __('Updated') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($stats['recent'] as $sheet)
                            <tr>
                                <td class="py-2 tabular-nums">{{ $sheet->year }}</td>
                                <td class="py-2 text-gray-900">{{ $sheet->title }}</td>
                                <td class="py-2 text-gray-700">{{ $sheet->user?->name }}</td>
                                <td class="py-2 text-end text-gray-500">{{ $sheet->updated_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-center text-gray-500">{{ __('No data yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
