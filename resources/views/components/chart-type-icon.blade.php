@props(['type'])

{{-- Petit pictogramme de chaque type de graphique, affiché sur les tuiles de choix de la page Paramétrage. --}}
<svg viewBox="0 0 48 32" fill="none" aria-hidden="true" {{ $attributes->merge(['class' => 'h-8 w-12']) }}>
    @switch($type)
        @case('pie')
            <circle cx="24" cy="16" r="12" fill="currentColor" opacity=".25" /><path d="M24 16V4a12 12 0 0 1 11.4 15.7Z" fill="currentColor" />
            @break
        @case('donut')
            <circle cx="24" cy="16" r="10" stroke="currentColor" stroke-opacity=".25" stroke-width="5" /><path d="M24 6a10 10 0 0 1 9.5 13" stroke="currentColor" stroke-width="5" />
            @break
        @case('bar')
        @case('totals')
            <rect x="8" y="14" width="7" height="14" rx="1" fill="currentColor" /><rect x="20" y="6" width="7" height="22" rx="1" fill="currentColor" opacity=".7" /><rect x="32" y="18" width="7" height="10" rx="1" fill="currentColor" opacity=".45" />
            @break
        @case('hbar')
            <rect x="6" y="5" width="30" height="6" rx="1" fill="currentColor" /><rect x="6" y="13" width="20" height="6" rx="1" fill="currentColor" opacity=".7" /><rect x="6" y="21" width="12" height="6" rx="1" fill="currentColor" opacity=".45" />
            @break
        @case('grouped')
            <rect x="6" y="12" width="5" height="16" fill="currentColor" /><rect x="11" y="18" width="5" height="10" fill="currentColor" opacity=".45" /><rect x="22" y="6" width="5" height="22" fill="currentColor" /><rect x="27" y="14" width="5" height="14" fill="currentColor" opacity=".45" /><rect x="38" y="16" width="5" height="12" fill="currentColor" /><rect x="43" y="20" width="4" height="8" fill="currentColor" opacity=".45" />
            @break
        @case('stacked')
            <rect x="8" y="16" width="8" height="12" fill="currentColor" /><rect x="8" y="8" width="8" height="8" fill="currentColor" opacity=".45" /><rect x="20" y="12" width="8" height="16" fill="currentColor" /><rect x="20" y="4" width="8" height="8" fill="currentColor" opacity=".45" /><rect x="32" y="20" width="8" height="8" fill="currentColor" /><rect x="32" y="14" width="8" height="6" fill="currentColor" opacity=".45" />
            @break
        @case('hstacked')
            <rect x="6" y="5" width="20" height="6" fill="currentColor" /><rect x="26" y="5" width="14" height="6" fill="currentColor" opacity=".45" /><rect x="6" y="13" width="14" height="6" fill="currentColor" /><rect x="20" y="13" width="10" height="6" fill="currentColor" opacity=".45" /><rect x="6" y="21" width="24" height="6" fill="currentColor" /><rect x="30" y="21" width="8" height="6" fill="currentColor" opacity=".45" />
            @break
        @case('line')
            <path d="M5 24 15 14l8 6 9-12 11 6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" /><path d="M5 28 15 22l8 2 9-6 11 2" stroke="currentColor" stroke-opacity=".4" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
            @break
    @endswitch
</svg>
