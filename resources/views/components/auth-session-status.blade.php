{{-- Message de confirmation affiché sur les pages d'authentification (par exemple après l'envoi d'un lien). --}}
@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-green-600']) }}>
        {{ $status }}
    </div>
@endif
