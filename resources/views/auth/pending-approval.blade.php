{{-- Message affiché aux comptes en attente de validation par un administrateur. --}}
<x-guest-layout>
    <div class="text-center">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700 ring-1 ring-amber-600/20">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
        </span>
        <h1 class="mt-4 text-lg font-semibold text-gray-900">{{ __('Account waiting for approval') }}</h1>
        <p class="mt-2 text-sm text-gray-600">{{ __('Your account has been created. An administrator must approve it, and confirm your regional court or chamber, before you can use the application.') }}</p>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">
        @csrf
        <button type="submit" class="text-sm text-gray-600 underline hover:text-gray-900">{{ __('Log Out') }}</button>
    </form>
</x-guest-layout>
