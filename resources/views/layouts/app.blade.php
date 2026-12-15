<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ config('madarij.tagline') }}">
        <title>@hasSection('title')@yield('title') · @endif{{ config('madarij.title') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/madarij-mark.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:right-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-brand">تخطَّ إلى المحتوى</a>

        @include('partials.header')

        <main id="main" class="flex-1">
            @yield('content')
        </main>

        @include('partials.footer')
    </body>
</html>
