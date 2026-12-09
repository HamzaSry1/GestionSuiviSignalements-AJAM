<x-app-layout :title="$spreadsheet->year.' — '.$spreadsheet->title">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    <a href="{{ route('dashboard') }}" class="text-gray-500 hover:text-gray-700">{{ __('Dashboard') }}</a>
                    / {{ $spreadsheet->year }} — {{ $spreadsheet->title }}
                </h2>
                <p id="submission-status" class="mt-1 text-sm text-gray-500">
                    @if ($spreadsheet->latestSubmission)
                        {{ __('Last submitted :time', ['time' => $spreadsheet->latestSubmission->submitted_at->diffForHumans()]) }}
                    @else
                        {{ __('Not submitted yet: the administration cannot see this spreadsheet.') }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-secondary-button type="button" data-action="add-row">{{ __('Add row') }}</x-secondary-button>
                <x-secondary-button type="button" data-action="remove-rows">{{ __('Delete selected rows') }}</x-secondary-button>
                <x-secondary-button type="button" data-action="add-column">{{ __('Add column') }}</x-secondary-button>
                <span id="save-status" class="mx-2 text-sm text-gray-500" aria-live="polite">{{ __('Saved') }}</span>
                <x-secondary-button id="save-button" type="button">{{ __('Save') }}</x-secondary-button>
                <x-primary-button id="submit-button" type="button" class="bg-green-700 hover:bg-green-600 focus:bg-green-600 active:bg-green-800">
                    {{ __('Submit to the administration') }}
                </x-primary-button>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-2">
                <x-spreadsheet-grid
                    :url="route('api.v1.spreadsheets.show', $spreadsheet)"
                    :submit-url="route('api.v1.spreadsheets.submissions.store', $spreadsheet)" />
            </div>
        </div>
    </div>
</x-app-layout>
