<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ config('app.available_locales.'.app()->getLocale().'.dir', 'ltr') }}">
    <head>
        @include('partials.head')

        {{-- Feuilles de style et scripts compilés par Vite --}}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            {{-- Titre de la page --}}
            @isset($header)
                <header class="bg-white shadow print:shadow-none">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            {{-- Contenu de la page --}}
            <main>
                {{ $slot }}
            </main>

            {{-- Gestion et suivi des signalements, développé par Hamza SRAIDI. --}}
        </div>
        <x-confirm-dialog />
    </body>
</html>
