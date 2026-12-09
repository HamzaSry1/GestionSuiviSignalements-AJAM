{{-- Liste des tableaux soumis (dernière version de chacun), filtrable par unité ; les soumissions non encore ouvertes sont mises en évidence. --}}
<x-app-layout :title="__('Submitted spreadsheets')">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Submitted spreadsheets') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('Each line shows the latest version a user sent. Drafts are never shown here.') }}</p>
            </div>
            <form method="GET" action="{{ route('admin.submissions.index') }}">
                <x-organization-unit-select name="unit" :units="$units" :selected="$unitId" :placeholder="__('All units')"
                                            class="h-9 py-0 text-sm" onchange="this.form.submit()" :aria-label="__('Filter by unit')" />
            </form>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-lg overflow-x-auto">
                <table class="table-stack w-full text-sm">
                    <thead class="bg-gray-50 text-gray-500">
                        <tr>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Year') }}</th>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Title') }}</th>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Owner') }}</th>
                            <th class="px-6 py-3 text-start font-medium">{{ __('Unit') }}</th>
                            <th class="px-6 py-3 text-end font-medium">{{ __('Versions') }}</th>
                            <th class="px-6 py-3 text-end font-medium">{{ __('Submitted') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($submissions as $submission)
                            @php($isNew = in_array($submission->id, $unreadSubmissionIds, true))
                            <tr @class(['bg-indigo-50' => $isNew])>
                                <td class="px-6 py-3 tabular-nums">{{ $submission->year }}</td>
                                <td class="px-6 py-3">
                                    <a href="{{ route('admin.submissions.show', $submission) }}" class="text-indigo-700 hover:underline">{{ $submission->title }}</a>
                                    @if ($isNew)
                                        <span class="ms-2 rounded-full bg-indigo-600 px-2 py-0.5 text-xs font-medium text-white">{{ __('New') }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-gray-700">{{ $submission->user?->name }} <span class="text-gray-400">{{ $submission->user?->email }}</span></td>
                                <td class="px-6 py-3 text-gray-700">{{ $submission->organizationUnit?->name ?? '—' }}</td>
                                <td class="px-6 py-3 text-end tabular-nums">{{ $submission->versions_count }}</td>
                                <td class="px-6 py-3 text-end text-gray-500">{{ $submission->submitted_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">{{ __('No spreadsheet has been submitted yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $submissions->links() }}</div>
        </div>
    </div>
</x-app-layout>
