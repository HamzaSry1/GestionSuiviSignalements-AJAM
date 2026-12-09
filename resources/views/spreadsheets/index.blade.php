<x-app-layout :title="__('Dashboard')">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My spreadsheets') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('status') }}</div>
            @endif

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

            <div class="bg-white shadow-sm sm:rounded-lg divide-y">
                @forelse ($spreadsheets as $spreadsheet)
                    <div x-data="{ editing: false }" class="flex flex-wrap items-center justify-between gap-4 px-6 py-4">
                        <div class="flex items-center gap-4 min-w-0">
                            <span class="font-semibold text-gray-900 tabular-nums">{{ $spreadsheet->year }}</span>

                            <a x-show="! editing" href="{{ route('spreadsheets.show', $spreadsheet->year) }}"
                               class="text-indigo-700 hover:underline truncate">{{ $spreadsheet->title }}</a>

                            <form x-show="editing" x-cloak method="POST" action="{{ route('spreadsheets.update', $spreadsheet) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <x-text-input name="title" type="text" class="block w-56 text-sm" value="{{ $spreadsheet->title }}"
                                              maxlength="255" required :aria-label="__('Title')" />
                                <x-primary-button>{{ __('Save') }}</x-primary-button>
                                <x-secondary-button type="button" x-on:click="editing = false">{{ __('Cancel') }}</x-secondary-button>
                            </form>
                        </div>

                        <div class="flex items-center gap-3 text-sm">
                            @if ($spreadsheet->latestSubmission === null)
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{{ __('Draft, not submitted') }}</span>
                            @elseif ($spreadsheet->hasUnsubmittedChanges())
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800"
                                      title="{{ __('Last submitted :time', ['time' => $spreadsheet->latestSubmission->submitted_at->diffForHumans()]) }}">{{ __('Changed since submission') }}</span>
                            @else
                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-800"
                                      title="{{ $spreadsheet->latestSubmission->submitted_at->diffForHumans() }}">{{ __('Submitted') }}</span>
                            @endif
                            <span class="text-gray-400">{{ __('Updated') }} {{ $spreadsheet->updated_at->diffForHumans() }}</span>
                            <a href="{{ route('spreadsheets.show', $spreadsheet->year) }}" class="text-gray-700 hover:text-gray-900">{{ __('Open') }}</a>
                            <button type="button" x-show="! editing" x-on:click="editing = true" class="text-gray-700 hover:text-gray-900">{{ __('Rename') }}</button>
                            <form method="POST" action="{{ route('spreadsheets.destroy', $spreadsheet) }}"
                                  x-on:submit="if (! confirm(@js(__('Delete the :year spreadsheet? This cannot be undone.', ['year' => $spreadsheet->year])))) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-8 text-center text-gray-500">{{ __('No spreadsheet yet. Create one for a year above.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
