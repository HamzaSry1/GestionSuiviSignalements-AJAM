<x-app-layout :title="$spreadsheet->year.' — '.$spreadsheet->title">
    @php
        $messages = [
            'saved' => __('Saved'),
            'saving' => __('Saving…'),
            'unsaved' => __('Unsaved changes'),
            'loadFailed' => __('Could not load the spreadsheet'),
            'network' => __('Network error, will retry'),
            'invalid' => __('Invalid data'),
            'expired' => __('Session expired, please reload the page'),
            'failed' => __('Save failed'),
            'selectRows' => __('Select the rows to delete first.'),
        ];
    @endphp

    @push('head')
        @vite('resources/js/spreadsheet.js')
    @endpush

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                <a href="{{ route('dashboard') }}" class="text-gray-500 hover:text-gray-700">{{ __('Dashboard') }}</a>
                / {{ $spreadsheet->year }} — {{ $spreadsheet->title }}
            </h2>
            <div class="flex flex-wrap items-center gap-2">
                <x-secondary-button type="button" data-action="add-row">{{ __('Add row') }}</x-secondary-button>
                <x-secondary-button type="button" data-action="remove-rows">{{ __('Delete selected rows') }}</x-secondary-button>
                <x-secondary-button type="button" data-action="add-column">{{ __('Add column') }}</x-secondary-button>
                <span id="save-status" class="mx-2 text-sm text-gray-500" aria-live="polite">{{ __('Saved') }}</span>
                <x-primary-button id="save-button" type="button">{{ __('Save') }}</x-primary-button>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-2">
                <div id="spreadsheet"
                     data-url="{{ route('api.v1.spreadsheets.show', $spreadsheet) }}"
                     data-language="{{ config('app.available_locales.'.app()->getLocale().'.handsontable', 'fr-FR') }}"
                     data-direction="{{ config('app.available_locales.'.app()->getLocale().'.dir', 'ltr') }}"
                     data-messages="{{ json_encode($messages) }}"
                     class="w-full"></div>
            </div>
        </div>
    </div>
</x-app-layout>
