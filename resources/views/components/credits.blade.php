{{-- Author credit, on every page (screen only). --}}
<footer {{ $attributes->merge(['class' => 'py-6 text-center text-xs text-gray-500 print:hidden']) }}>
    © {{ now()->year }} {{ __(config('app.name')) }} · {{ __('Developed by') }} <span class="font-semibold text-gray-700">Hamza SRAIDI</span>
</footer>
