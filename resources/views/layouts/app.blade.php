<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="{{ config('madarij.tagline') }}">
        <title>@hasSection('title')@yield('title') · @endif{{ config('madarij.title') }}</title>
        @if (app()->environment('staging'))
            <meta name="robots" content="noindex, nofollow">
        @endif
        <link rel="icon" type="image/png" href="{{ asset('images/madarij-mark.png') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:right-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-brand">تخطَّ إلى المحتوى</a>

        @if (app()->environment('staging'))
            <div class="bg-gold px-4 py-2 text-center text-sm font-semibold text-white">نسخة تجريبية للاختبار فقط · لا تُدخلي بيانات حقيقية</div>
        @endif

        @include('partials.header')

        <main id="main">
            @yield('content')
        </main>

        @include('partials.footer')
    </body>
</html>
