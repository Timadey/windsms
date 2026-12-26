<!DOCTYPE html>
@php($chosen = request()->cookie('appearance'))
@php($appearance = in_array($chosen, ['light', 'dark'], true) ? $chosen : 'system')
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-appearance="{{ $appearance }}" @class(['dark' => $appearance === 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Before anything is drawn, so a dark phone never flashes light. use-appearance.jsx takes over from here. --}}
        @if ($appearance === 'system')
            <script nonce="{{ Vite::cspNonce() }}">
                document.documentElement.classList.toggle('dark', matchMedia('(prefers-color-scheme: dark)').matches);
            </script>
        @endif

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #f5f9ff;
                color-scheme: light;
            }

            html.dark {
                background-color: #0b1e3a;
                color-scheme: dark;
            }
        </style>

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/brand/logo/windsms-favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/pages/{$page['component']}.jsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @include('partials.ws-splash')
        @inertia
    </body>
</html>
