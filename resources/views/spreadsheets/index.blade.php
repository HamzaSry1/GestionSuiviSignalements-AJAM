<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My spreadsheets') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-medium text-gray-900 mb-4">{{ __('New spreadsheet for a year') }}</h3>

                <form method="POST" action="{{ route('spreadsheets.store') }}" class="flex flex-wrap items-end gap-4">
                    @csrf
                    <div>
                        <x-input-label for="year" :value="__('Year')" />
                        <x-text-input id="year" name="year" type="number" min="1900" max="2100"
                                      class="mt-1 block w-32" :value="old('year', $suggestedYear)" required />
                    </div>
                    <div class="flex-1 min-w-48">
                        <x-input-label for="title" :value="__('Title (optional)')" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full"
                                      :value="old('title')" maxlength="255" />
                    </div>
                    <x-primary-button>{{ __('Create') }}</x-primary-button>
                </form>
                <x-input-error :messages="$errors->get('year')" class="mt-2" />
                <x-input-error :messages="$errors->get('title')" class="mt-2" />
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg">
                @forelse ($spreadsheets as $spreadsheet)
                    <a href="{{ route('spreadsheets.show', $spreadsheet->year) }}"
                       class="flex items-center justify-between px-6 py-4 border-b last:border-b-0 hover:bg-gray-50">
                        <span>
                            <span class="font-semibold text-gray-900">{{ $spreadsheet->year }}</span>
                            <span class="ml-3 text-gray-600">{{ $spreadsheet->title }}</span>
                        </span>
                        <span class="text-sm text-gray-400">
                            {{ __('Updated') }} {{ $spreadsheet->updated_at->diffForHumans() }}
                        </span>
                    </a>
                @empty
                    <p class="px-6 py-8 text-center text-gray-500">{{ __('No spreadsheet yet. Create one for a year above.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
