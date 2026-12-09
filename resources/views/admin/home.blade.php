{{-- Page d'accueil des administrateurs : une carte d'accès rapide par module de l'administration, avec un chiffre clé sur chacune. --}}
<x-app-layout :title="__('Dashboard')">
    <x-slot name="header">
        <h2 class="font-semibold text-2xl text-gray-800 leading-tight">{{ __('Hello, :name', ['name' => $user->name]) }}</h2>
        <p class="mt-1 text-sm text-gray-500">{{ __('Welcome to :app. Pick a section to get started.', ['app' => __(config('app.name'))]) }}</p>
    </x-slot>

    @php
        $cards = [
            ['route' => 'admin.dashboard', 'icon' => 'admin', 'title' => __('Administration'), 'text' => __('Overview of the spreadsheets submitted by each chamber and regional court.')],
            ['route' => 'admin.reports', 'icon' => 'statistics', 'title' => __('Statistics'), 'text' => __('Breakdown of the reports and of their proposed outcome, exportable to PDF.'), 'figure' => $reports],
            ['route' => 'admin.settings.edit', 'icon' => 'settings', 'title' => __('Settings'), 'text' => __('Colours, heading, content and charts of the PDF export.')],
            ['route' => 'admin.submissions.index', 'icon' => 'submissions', 'title' => __('Submissions'), 'text' => __('Spreadsheets sent by the users, version by version.'), 'figure' => $submissions, 'badge' => $unread],
            ['route' => 'admin.users.index', 'icon' => 'users', 'title' => __('Users'), 'text' => __('Accounts, their chamber or regional court, and administrator rights.'), 'figure' => $users],
            ['route' => 'admin.monitoring', 'icon' => 'monitoring', 'title' => __('Monitoring'), 'text' => __('Activity, performance, errors, security and health of the server.')],
        ];
    @endphp

    <div class="py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-500">{{ __('Quick access') }}</h3>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($cards as $card)
                    <a href="{{ route($card['route']) }}"
                       class="group relative flex gap-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-100 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-green-700/30 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-700">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-green-50 text-green-800 transition group-hover:bg-green-800 group-hover:text-white">
                            <x-nav-icon :name="$card['icon']" class="h-6 w-6" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2 text-base font-semibold text-gray-900">
                                {{ $card['title'] }}
                                @if ($card['badge'] ?? 0)
                                    <span class="inline-flex min-w-5 justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white"
                                          title="{{ __('New submissions: :count', ['count' => $card['badge']]) }}">{{ $card['badge'] }}</span>
                                @endif
                            </span>
                            <span class="mt-1 block text-sm leading-relaxed text-gray-500">{{ $card['text'] }}</span>
                            @isset($card['figure'])
                                <span class="mt-3 block text-2xl font-semibold tabular-nums text-gray-900">{{ $card['figure'] }}</span>
                            @endisset
                        </span>
                        <span class="self-center text-gray-300 transition group-hover:text-green-800 rtl:rotate-180" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
