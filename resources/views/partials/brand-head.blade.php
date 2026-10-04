{{-- En-tête commun aux pages de la plateforme (polices et assets de la marque OuiDay). --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#1C1714">
@include('partials.favicons')

<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'OuiDay') }}</title>

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,500i,600,600i|manrope:400,500,600,700&display=swap" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])
