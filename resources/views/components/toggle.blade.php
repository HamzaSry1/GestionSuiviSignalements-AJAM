@props(['name', 'value' => '1', 'checked' => false, 'label' => null, 'description' => null])

{{-- Interrupteur on/off accessible : une vraie case à cocher, affichée comme un bouton glissant. --}}
<label {{ $attributes->merge(['class' => 'flex cursor-pointer items-start justify-between gap-4']) }}>
    @if ($label)
        <span class="min-w-0">
            <span class="block text-sm font-medium text-gray-900">{{ $label }}</span>
            @if ($description)
                <span class="mt-0.5 block text-xs text-gray-500">{{ $description }}</span>
            @endif
        </span>
    @endif
    <span class="relative mt-0.5 inline-flex shrink-0">
        <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked) class="peer sr-only">
        <span class="h-6 w-11 rounded-full bg-gray-200 transition peer-checked:bg-green-700 peer-focus-visible:ring-2 peer-focus-visible:ring-green-600 peer-focus-visible:ring-offset-2"></span>
        <span class="absolute start-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5 rtl:peer-checked:-translate-x-5"></span>
    </span>
</label>
