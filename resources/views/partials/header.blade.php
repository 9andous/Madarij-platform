@php
    $applyUrl = Route::has('apply') ? route('apply') : route('home').'#conditions';
@endphp
<header class="sticky top-0 z-40 border-b border-line bg-paper/95 backdrop-blur">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-3">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ asset('images/madarij-mark.png') }}" alt="شعار مدارج" width="56" height="42" class="h-11 w-auto">
            <span class="sr-only">{{ config('madarij.title') }}</span>
        </a>

        <nav aria-label="أقسام الصفحة" class="hidden lg:block">
            <ul class="flex items-center gap-6 text-sm text-muted">
                <li><a href="#about" class="hover:text-brand">عن البرنامج</a></li>
                <li><a href="#stages" class="hover:text-brand">المراحل</a></li>
                <li><a href="#courses" class="hover:text-brand">الدورات</a></li>
                <li><a href="#prizes" class="hover:text-brand">الجوائز</a></li>
                <li><a href="#conditions" class="hover:text-brand">شروط التقديم</a></li>
                <li><a href="#faq" class="hover:text-brand">الأسئلة الشائعة</a></li>
            </ul>
        </nav>

        <div class="flex items-center gap-2">
            @if (Route::has('login'))
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-xl px-4 text-sm font-medium text-brand hover:bg-cream">دخول</a>
            @endif
            <a href="{{ $applyUrl }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand px-5 text-sm font-semibold text-white hover:bg-brand-2">سجّلي الآن</a>
        </div>
    </div>
</header>
