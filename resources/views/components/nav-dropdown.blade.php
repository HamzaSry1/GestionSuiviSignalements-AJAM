@props(['label', 'icon', 'active' => false, 'badge' => 0])

{{--
    Menu déroulant de l'en-tête : regroupe plusieurs rubriques sous un seul lien pour alléger la barre.
    S'ouvre au clic ou au clavier (flèche bas), se ferme au clic extérieur ou avec Échap.
--}}
<div class="relative flex" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    <button type="button" x-on:click="open = ! open" x-on:keydown.arrow-down.prevent="open = true; $nextTick(() => $refs.menu.querySelector('a')?.focus())"
            x-bind:aria-expanded="open" aria-haspopup="true"
            @class([
                'inline-flex items-center gap-1.5 whitespace-nowrap border-b-2 px-1 pt-1 text-sm font-medium leading-5 transition focus:outline-none',
                'border-green-700 text-gray-900' => $active,
                'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' => ! $active,
            ])>
        <x-nav-icon :name="$icon" class="h-5 w-5" />
        {{ $label }}
        @if ($badge)
            <span class="inline-flex min-w-5 justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white">{{ $badge }}</span>
        @endif
        <svg class="h-4 w-4 transition" x-bind:class="open && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
    </button>

    <div x-show="open" x-cloak x-ref="menu"
         x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="absolute start-0 top-full z-50 mt-1 w-80 rounded-xl bg-white p-2 shadow-lg ring-1 ring-black/5">
        {{ $slot }}
    </div>
</div>
