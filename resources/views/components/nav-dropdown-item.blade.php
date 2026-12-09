@props(['href', 'icon', 'title', 'description' => null, 'active' => false, 'badge' => 0])

{{-- Une rubrique d'un menu déroulant de l'en-tête : icône, titre, courte description et pastille éventuelle. --}}
<a href="{{ $href }}" @if ($active) aria-current="page" @endif
   @class([
       'group flex items-start gap-3 rounded-lg p-3 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-green-700',
       'bg-green-50' => $active,
       'hover:bg-gray-50' => ! $active,
   ])>
    <span @class([
        'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition',
        'bg-green-800 text-white' => $active,
        'bg-gray-100 text-gray-600 group-hover:bg-green-800 group-hover:text-white' => ! $active,
    ])>
        <x-nav-icon :name="$icon" class="h-5 w-5" />
    </span>
    <span class="min-w-0">
        <span class="flex items-center gap-2 text-sm font-semibold text-gray-900">
            {{ $title }}
            @if ($badge)
                <span class="inline-flex min-w-5 justify-center rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white">{{ $badge }}</span>
            @endif
        </span>
        @if ($description)
            <span class="mt-0.5 block text-xs leading-relaxed text-gray-500">{{ $description }}</span>
        @endif
    </span>
</a>
