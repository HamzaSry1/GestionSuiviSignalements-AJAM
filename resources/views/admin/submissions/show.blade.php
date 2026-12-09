{{-- Consultation en lecture seule d'une soumission : la grille telle que l'utilisateur l'a envoyée, avec sa mise en forme. --}}
<x-app-layout :title="$submission->year.' — '.$submission->title">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('admin.submissions.index') }}" class="text-gray-500 hover:text-gray-700">{{ __('Submitted spreadsheets') }}</a>
            / {{ $submission->year }} — {{ $submission->title }}
        </h2>
        <p class="mt-1 text-sm text-gray-500">
            {{ __('Submitted by :name on :date (read only).', [
                'name' => $submission->user->name,
                'date' => $submission->submitted_at->translatedFormat('j F Y, H:i'),
            ]) }}
            @if ($submission->organizationUnit)
                <span class="ms-2 inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">{{ $submission->organizationUnit->name }}</span>
            @endif
        </p>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm rounded-lg p-2">
                <x-spreadsheet-grid :url="route('api.v1.submissions.show', $submission)" readonly />
            </div>
        </div>
    </div>
</x-app-layout>
