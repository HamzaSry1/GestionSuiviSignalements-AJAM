{{-- Tableau de bord de l'utilisateur : ses tableaux annuels, leur état de soumission et la création d'un nouveau tableau. --}}
<x-app-layout :title="__('Dashboard')">
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My spreadsheets') }}</h2>
            @if ($unit = auth()->user()->organizationUnit)
                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">{{ $unit->name }}</span>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg divide-y">
                <form method="POST" action="{{ route('spreadsheets.store') }}" class="bg-gray-50/60 px-4 py-4 sm:px-6 rounded-t-lg">
                    @csrf
                    <div class="flex flex-wrap items-center gap-3">
                        <input id="year" name="year" type="number" min="1900" max="2100" required
                               value="{{ old('year', $suggestedYear) }}"
                               aria-label="{{ __('Year') }}" title="{{ __('Year') }}"
                               class="h-9 w-24 rounded-lg border-gray-200 text-sm font-semibold tabular-nums shadow-sm focus:border-green-600 focus:ring-green-600" />
                        <input id="title" name="title" type="text" maxlength="255"
                               value="{{ old('title') }}" @if (request()->boolean('new')) autofocus @endif
                               placeholder="{{ __('New spreadsheet: title (optional)') }}" aria-label="{{ __('Title (optional)') }}"
                               class="h-9 min-w-48 flex-1 rounded-lg border-gray-200 text-sm shadow-sm placeholder:text-gray-400 focus:border-green-600 focus:ring-green-600" />
                        <button type="submit" class="inline-flex h-9 items-center gap-2 rounded-lg bg-green-700 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-green-600 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-1">
                            {{ __('Create') }}
                        </button>
                    </div>
                    <x-input-error :messages="$errors->get('year')" class="mt-2" />
                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                </form>

                @forelse ($spreadsheets as $spreadsheet)
                    <div x-data="{ editing: false }" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-4 sm:px-6">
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

                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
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
                            {{-- Un tableau déjà soumis ne peut plus être supprimé (voir SpreadsheetPolicy::delete). --}}
                            @if ($spreadsheet->latestSubmission === null)
                            <form method="POST" action="{{ route('spreadsheets.destroy', $spreadsheet) }}"
                                  x-data x-on:submit.prevent="appConfirm({ title: @js(__('Delete the :year spreadsheet?', ['year' => $spreadsheet->year])), message: @js(__('The spreadsheet and its content will be deleted. This cannot be undone.')), confirmLabel: @js(__('Delete')) }).then((confirmed) => confirmed && $el.submit())">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800">{{ __('Delete') }}</button>
                            </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="px-6 py-10 text-center text-sm text-gray-500">{{ __('No spreadsheet yet. Choose a year above and click Create.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
