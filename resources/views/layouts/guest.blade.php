<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="icon" type="image/x-icon" href="{{ asset('assets/icons/chat-bubble.png') }}">

        <title>{{ $title ?? 'Chat App' }}</title>

        {{ $head ?? '' }}

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <link rel="stylesheet" href="{{ asset('assets/css/guest/style.css') }}">
    </head>
<body>

    {{ $slot }}

    <script src="{{ asset('assets/js/guest/script.js') }}"></script>

    {{ $scripts ?? '' }}
</body>
</html>