<x-app-layout :title="__('Dashboard')">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('My spreadsheets') }}
            </h2>
            <button type="button" x-data x-on:click="$dispatch('open-modal', 'new-spreadsheet')" class="inline-flex h-9 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" /></svg>
                {{ __('New spreadsheet') }}
            </button>
        </div>
    </x-slot>

    <x-modal name="new-spreadsheet" :show="$errors->has('year') || $errors->has('title') || request()->boolean('new')" maxWidth="md" focusable>
        <form method="POST" action="{{ route('spreadsheets.store') }}" class="p-6">
            @csrf
            <h3 class="text-lg font-medium text-gray-900">{{ __('New spreadsheet for a year') }}</h3>

            <div class="mt-5 space-y-4">
                <div>
                    <x-input-label for="year" :value="__('Year')" />
                    <x-text-input id="year" name="year" type="number" min="1900" max="2100"
                                  class="mt-1 block w-32" :value="old('year', $suggestedYear)" required />
                    <x-input-error :messages="$errors->get('year')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="title" :value="__('Title (optional)')" />
                    <x-text-input id="title" name="title" type="text" class="mt-1 block w-full"
                                  :value="old('title')" maxlength="255" />
                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')" class="inline-flex h-9 items-center rounded-lg border border-gray-200 bg-white px-4 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">{{ __('Cancel') }}</button>
                <button type="submit" class="inline-flex h-9 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1">{{ __('Create') }}</button>
            </div>
        </form>
    </x-modal>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('status') }}</div>
            @endif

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
                    <div class="px-6 py-12 text-center">
                        <p class="text-gray-500">{{ __('No spreadsheet yet.') }}</p>
                        <button type="button" x-data x-on:click="$dispatch('open-modal', 'new-spreadsheet')" class="mt-4 inline-flex h-9 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" /></svg>
                            {{ __('New spreadsheet') }}
                        </button>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
