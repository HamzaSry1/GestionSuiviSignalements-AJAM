{{-- Balises communes de l'en-tête HTML : encodage, affichage mobile, auteur, jeton CSRF, polices et icônes. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="author" content="Hamza SRAIDI">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ isset($title) ? $title.' · ' : '' }}{{ __(config('app.name')) }}</title>
@include('partials.favicons')

{{-- Polices : Figtree pour le texte latin, Cairo pour l'arabe --}}
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=figtree:400,500,600|cairo:400,500,600,700&display=swap" rel="stylesheet" />
