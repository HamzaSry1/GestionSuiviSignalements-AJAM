<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ config('app.available_locales.'.app()->getLocale().'.dir', 'ltr') }}">
    <head>
        @include('partials.head')

        {{-- Feuilles de style et scripts compilés par Vite --}}
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div>
                <a href="{{ route('login') }}">
                    <x-application-logo class="w-24 h-24 mx-auto" />
                </a>
            </div>

            <h1 class="mt-4 text-center text-xl font-semibold text-gray-800">{{ __(config('app.name')) }}</h1>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>

            {{-- Gestion et suivi des signalements, développé par Hamza SRAIDI. --}}
        </div>
    </body>
</html>
