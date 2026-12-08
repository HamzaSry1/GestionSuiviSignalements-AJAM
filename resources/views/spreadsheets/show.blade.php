<x-app-layout>
    @push('head')
        @vite('resources/js/spreadsheet.js')
    @endpush

    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                <a href="{{ route('spreadsheets.index') }}" class="text-gray-500 hover:text-gray-700">{{ __('Spreadsheets') }}</a>
                / {{ $spreadsheet->year }} — {{ $spreadsheet->title }}
            </h2>
            <div class="flex items-center gap-4">
                <span id="save-status" class="text-sm text-gray-500" aria-live="polite">{{ __('Saved') }}</span>
                <x-primary-button id="save-button" type="button">{{ __('Save') }}</x-primary-button>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-2">
                <div id="spreadsheet"
                     data-url="{{ route('api.v1.spreadsheets.show', $spreadsheet) }}"
                     class="w-full"></div>
            </div>
        </div>
    </div>
</x-app-layout>
