<x-app-layout :title="$spreadsheet->year.' — '.$spreadsheet->title">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <nav class="flex items-center gap-1.5 text-sm text-gray-500">
                    <a href="{{ route('dashboard') }}" class="hover:text-gray-700">{{ __('Dashboard') }}</a>
                    <svg class="h-4 w-4 text-gray-300 rtl:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.17 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ $spreadsheet->year }}</span>
                </nav>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h2 class="truncate text-xl font-semibold leading-tight text-gray-800">{{ $spreadsheet->title }}</h2>
                    @if ($spreadsheet->latestSubmission)
                        <span id="submission-status" class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/20">
                            {{ __('Last submitted :time', ['time' => $spreadsheet->latestSubmission->submitted_at->diffForHumans()]) }}
                        </span>
                    @else
                        <span id="submission-status"
                              title="{{ __('Not submitted yet: the administration cannot see this spreadsheet.') }}"
                              class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                            {{ __('Draft, not submitted') }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3">
                <span id="save-status" class="inline-flex items-center gap-2 text-sm text-gray-500" aria-live="polite" title="Ctrl+S">
                    <span data-dot class="h-2 w-2 rounded-full bg-green-500"></span>
                    <span data-text>{{ __('Saved') }}</span>
                </span>

                <button id="submit-button" type="button"
                        title="{{ __('Submit to the administration') }}"
                        class="inline-flex h-9 items-center gap-2 rounded-lg bg-green-700 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-1 disabled:cursor-wait disabled:opacity-60">
                    <svg class="h-4 w-4 rtl:-scale-x-100" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M3.1 2.29a.75.75 0 0 0-.95.93l1.41 4.92a1.5 1.5 0 0 0 1.18 1.06L10.5 10l-5.76.8a1.5 1.5 0 0 0-1.18 1.06l-1.41 4.92a.75.75 0 0 0 .95.93 28.9 28.9 0 0 0 15.29-7.15.75.75 0 0 0 0-1.12A28.9 28.9 0 0 0 3.1 2.29Z" />
                    </svg>
                    {{ __('Submit') }}
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="relative rounded-xl bg-white shadow-sm ring-1 ring-gray-100">
                <div id="drop-overlay" aria-hidden="true"
                     class="pointer-events-none absolute inset-0 z-40 hidden flex-col items-center justify-center gap-3 rounded-xl border-2 border-dashed border-green-600 bg-green-50/90 text-center">
                    <svg class="h-10 w-10 text-green-700" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M10 3v10m-4-4 4 4 4-4" /><path d="M3.5 13.5v1.75c0 .97.78 1.75 1.75 1.75h9.5c.97 0 1.75-.78 1.75-1.75V13.5" /></svg>
                    <p class="text-lg font-semibold text-green-900">{{ __('Drop your Excel or CSV file here') }}</p>
                    <p class="text-sm text-green-800">{{ __('Its content will replace the content of this spreadsheet.') }}</p>
                </div>
                <x-spreadsheet-toolbar class="relative z-20" />
                <div class="relative z-0 isolate p-2">
                    <x-spreadsheet-grid
                        :url="route('api.v1.spreadsheets.show', $spreadsheet)"
                        :submit-url="route('api.v1.spreadsheets.submissions.store', $spreadsheet)" />
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
