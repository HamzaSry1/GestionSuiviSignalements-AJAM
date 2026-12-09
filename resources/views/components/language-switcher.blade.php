{{-- Sélecteur de langue (français / arabe). --}}
<nav {{ $attributes->merge(['class' => 'flex items-center gap-1 text-sm']) }} aria-label="{{ __('Language') }}">
    @foreach (config('app.available_locales') as $code => $locale)
        @if (app()->getLocale() === $code)
            <span class="px-2 py-1 rounded-md bg-gray-800 text-white font-medium" aria-current="true" lang="{{ $code }}">{{ $locale['name'] }}</span>
        @else
            <a href="{{ route('locale.switch', $code) }}" hreflang="{{ $code }}" lang="{{ $code }}"
               class="px-2 py-1 rounded-md text-gray-600 hover:text-gray-900 hover:bg-gray-100">{{ $locale['name'] }}</a>
        @endif
    @endforeach
</nav>
