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

                <x-dropdown align="right" width="w-72">
                    <x-slot name="trigger">
                        <button type="button"
                                title="{{ __('More actions') }}"
                                aria-label="{{ __('More actions') }}"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 shadow-sm transition hover:bg-gray-50 hover:text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M3 10a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0Zm5.5 0a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0ZM15.5 8.5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3Z" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <button type="button" data-action="format-table" class="flex w-full items-center gap-3 px-4 py-2 text-start text-sm text-gray-700 hover:bg-gray-50">
                            <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M.99 5.24A2.25 2.25 0 0 1 3.25 3h13.5A2.25 2.25 0 0 1 19 5.25l.01 9.5A2.25 2.25 0 0 1 16.76 17H3.26A2.25 2.25 0 0 1 1 14.76l-.01-9.52Zm8.26 9.52v-.63a.75.75 0 0 0-.75-.75H2.5v.63c0 .41.34.75.75.75h6Zm1.5 0h6.01c.41 0 .75-.34.75-.75v-.63h-6a.75.75 0 0 0-.76.75v.63ZM17.5 11.5v-2h-6.75v2h6.75Zm-8.25 0v-2H2.5v2h6.75ZM2.5 8h15V5.25a.75.75 0 0 0-.75-.75H3.25a.75.75 0 0 0-.75.75V8Z" clip-rule="evenodd" /></svg>
                            {{ __('Format selection as table') }}
                        </button>
                        <div class="my-1 border-t border-gray-100"></div>
                        <button type="button" data-action="add-row" class="flex w-full items-center gap-3 px-4 py-2 text-start text-sm text-gray-700 hover:bg-gray-50">
                            <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" /></svg>
                            {{ __('Add row') }}
                        </button>
                        <button type="button" data-action="add-column" class="flex w-full items-center gap-3 px-4 py-2 text-start text-sm text-gray-700 hover:bg-gray-50">
                            <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" /></svg>
                            {{ __('Add column') }}
                        </button>
                        <div class="my-1 border-t border-gray-100"></div>
                        <button type="button" data-action="remove-rows" class="flex w-full items-center gap-3 px-4 py-2 text-start text-sm text-red-600 hover:bg-red-50">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.44c-.8.08-1.58.17-2.37.28a.75.75 0 1 0 .22 1.48l.15-.02.84 10.36A2.75 2.75 0 0 0 7.58 19h4.84a2.75 2.75 0 0 0 2.74-2.53L16 6.1l.15.03a.75.75 0 0 0 .22-1.49c-.79-.1-1.57-.2-2.37-.27v-.44A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.67.02 2.5.07v-.32c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.32C8.33 4.02 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd" /></svg>
                            {{ __('Delete selected rows') }}
                        </button>
                        <div class="my-1 border-t border-gray-100"></div>
                        <a href="{{ route('dashboard', ['new' => 1]) }}" class="flex w-full items-center gap-3 px-4 py-2 text-start text-sm text-gray-700 hover:bg-gray-50">
                            <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 3.5A1.5 1.5 0 0 1 4.5 2h6.88a1.5 1.5 0 0 1 1.06.44l4.12 4.12a1.5 1.5 0 0 1 .44 1.06v8.88a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 3 16.5v-13Zm7.75 5a.75.75 0 0 0-1.5 0v2.25H7a.75.75 0 0 0 0 1.5h2.25V14.5a.75.75 0 0 0 1.5 0v-2.25H13a.75.75 0 0 0 0-1.5h-2.25V8.5Z" /></svg>
                            {{ __('New spreadsheet') }}
                        </a>
                        <p class="mt-1 border-t border-gray-100 px-4 pb-1 pt-2 text-xs text-gray-400">{{ __('Tip: right-click a cell for more options.') }}</p>
                    </x-slot>
                </x-dropdown>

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
            <div class="isolate overflow-hidden rounded-xl bg-white p-2 shadow-sm ring-1 ring-gray-100">
                <x-spreadsheet-grid
                    :url="route('api.v1.spreadsheets.show', $spreadsheet)"
                    :submit-url="route('api.v1.spreadsheets.submissions.store', $spreadsheet)" />
            </div>
        </div>
    </div>
</x-app-layout>
