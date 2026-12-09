@props(['label', 'value', 'hint' => null, 'tone' => 'default'])

{{-- Chiffre clé d'une section du monitoring ; la couleur signale un état normal, à surveiller ou critique. --}}
@php
    $toneClasses = [
        'default' => 'text-gray-900',
        'good' => 'text-green-700',
        'warning' => 'text-amber-600',
        'danger' => 'text-red-600',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0 rounded-lg bg-gray-50 px-4 py-3 ring-1 ring-gray-100']) }}>
    <dt class="text-xs font-medium text-gray-500 [overflow-wrap:anywhere]">{{ $label }}</dt>
    <dd class="mt-1 text-2xl font-semibold tabular-nums {{ $toneClasses[$tone] ?? $toneClasses['default'] }}">{{ $value }}</dd>
    @if ($hint)
        <dd class="mt-0.5 text-xs text-gray-400">{{ $hint }}</dd>
    @endif
</div>
