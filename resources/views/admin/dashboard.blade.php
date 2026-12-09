{{-- Page « Vue d'ensemble » de l'administration : chiffres clés, tableaux soumis par année et par unité, utilisateurs les plus actifs et dernières soumissions. --}}
<x-app-layout :title="__('Administration')">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Statistics for all spreadsheets') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('Content figures only count submitted spreadsheets, never drafts.') }}</p>
            </div>
            <a href="{{ route('admin.submissions.index') }}" class="text-sm font-medium text-indigo-700 hover:underline">{{ __('Submitted spreadsheets') }} <span class="inline-block rtl:rotate-180">→</span></a>
        </div>
    </x-slot>

    @php
        $kpis = [
            ['label' => __('Users'), 'value' => $stats['users']],
            ['label' => __('Spreadsheets created'), 'value' => $stats['spreadsheets']],
            ['label' => __('Spreadsheets submitted'), 'value' => $stats['submitted']],
            ['label' => __('Awaiting submission'), 'value' => $stats['awaiting']],
            ['label' => __('Active users (last :days days)', ['days' => $activeDays]), 'value' => $stats['active_users']],
            ['label' => __('Rows with data'), 'value' => $stats['used_rows']],
            ['label' => __('Filled cells'), 'value' => $stats['filled_cells']],
        ];
        $maxPerYear = max(1, $stats['per_year']->max('total') ?? 1);
    @endphp

    <div class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <dl class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
                @foreach ($kpis as $kpi)
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <dt class="text-sm text-gray-500">{{ $kpi['label'] }}</dt>
                        <dd class="mt-2 text-2xl font-semibold text-gray-900 tabular-nums">{{ $kpi['value'] }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="bg-white shadow-sm rounded-lg p-6">
                    <h3 class="font-medium text-gray-900 mb-4">{{ __('Submitted spreadsheets per year') }}</h3>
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
                    <h3 class="font-medium text-gray-900 mb-4">{{ __('Users who submitted the most spreadsheets') }}</h3>
                    <table class="table-stack w-full text-sm">
                        <thead class="text-gray-500">
                            <tr>
                                <th class="text-start font-medium pb-2">{{ __('Name') }}</th>
                                <th class="text-end font-medium pb-2">{{ __('Submitted') }}</th>
                                <th class="text-end font-medium pb-2">{{ __('Last submission') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($stats['top_users'] as $user)
                                <tr>
                                    <td class="py-2 text-gray-900">{{ $user->name }} <span class="text-gray-400">{{ $user->email }}</span></td>
                                    <td class="py-2 text-end tabular-nums">{{ $user->submitted_count }}</td>
                                    <td class="py-2 text-end text-gray-500">
                                        {{ \Illuminate\Support\Carbon::parse($user->submissions_max_submitted_at)->diffForHumans() }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="py-4 text-center text-gray-500">{{ __('No data yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </section>
            </div>

            <section class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-medium text-gray-900 mb-4">{{ __('By regional court and chamber') }}</h3>
                <table class="table-stack w-full text-sm">
                    <thead class="text-gray-500">
                        <tr>
                            <th class="text-start font-medium pb-2">{{ __('Unit') }}</th>
                            <th class="text-end font-medium pb-2">{{ __('Users') }}</th>
                            <th class="text-end font-medium pb-2">{{ __('Spreadsheets created') }}</th>
                            <th class="text-end font-medium pb-2">{{ __('Spreadsheets submitted') }}</th>
                            <th class="text-end font-medium pb-2">{{ __('Last submission') }}</th>
                        </tr>
                    </thead>
                    @foreach ($stats['per_unit']->groupBy(fn ($unit) => $unit->type->value) as $group)
                        <tbody class="divide-y">
                            <tr class="bg-gray-50">
                                <th colspan="5" class="px-2 py-1.5 text-start text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $group->first()->type->groupLabel() }}</th>
                            </tr>
                            @foreach ($group as $unit)
                                <tr>
                                    <td class="py-2 ps-2">
                                        <a href="{{ route('admin.submissions.index', ['unit' => $unit->id]) }}" class="text-indigo-700 hover:underline">{{ $unit->name }}</a>
                                    </td>
                                    <td class="py-2 text-end tabular-nums">{{ $unit->users_count }}</td>
                                    <td class="py-2 text-end tabular-nums">{{ $unit->spreadsheets_count }}</td>
                                    <td class="py-2 text-end tabular-nums font-medium">{{ $unit->submitted_count }}</td>
                                    <td class="py-2 text-end text-gray-500">
                                        {{ $unit->submissions_max_submitted_at ? \Illuminate\Support\Carbon::parse($unit->submissions_max_submitted_at)->diffForHumans() : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </section>

            <section class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-medium text-gray-900 mb-4">{{ __('Latest submissions') }}</h3>
                <table class="table-stack w-full text-sm">
                    <thead class="text-gray-500">
                        <tr>
                            <th class="text-start font-medium pb-2">{{ __('Year') }}</th>
                            <th class="text-start font-medium pb-2">{{ __('Title') }}</th>
                            <th class="text-start font-medium pb-2">{{ __('Owner') }}</th>
                            <th class="text-start font-medium pb-2">{{ __('Unit') }}</th>
                            <th class="text-end font-medium pb-2">{{ __('Submitted') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($stats['recent'] as $submission)
                            <tr>
                                <td class="py-2 tabular-nums">{{ $submission->year }}</td>
                                <td class="py-2">
                                    <a href="{{ route('admin.submissions.show', $submission) }}" class="text-indigo-700 hover:underline">{{ $submission->title }}</a>
                                </td>
                                <td class="py-2 text-gray-700">{{ $submission->user?->name }}</td>
                                <td class="py-2 text-gray-700">{{ $submission->organizationUnit?->name ?? '—' }}</td>
                                <td class="py-2 text-end text-gray-500">{{ $submission->submitted_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-center text-gray-500">{{ __('No data yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>
