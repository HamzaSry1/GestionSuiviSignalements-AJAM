{{-- Bouton de la barre d'outils du tableur : porte la commande à exécuter (data-cmd) et son infobulle. --}}
@props(['cmd', 'label', 'value' => null, 'toggles' => null])

<button type="button"
        data-cmd="{{ $cmd }}"
        @if ($value !== null) data-value="{{ $value }}" @endif
        @if ($toggles !== null) data-toggles="{{ $toggles }}" aria-pressed="false" @endif
        title="{{ $label }}"
        aria-label="{{ $label }}"
        {{ $attributes->merge(['class' => 'inline-flex h-8 min-w-8 shrink-0 items-center justify-center rounded-md px-1.5 text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-600 aria-pressed:bg-green-50 aria-pressed:text-green-800 aria-pressed:ring-1 aria-pressed:ring-inset aria-pressed:ring-green-600/30']) }}>
    {{ $slot }}
</button>
