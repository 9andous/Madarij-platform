@php
    $sections = [
        'about' => 'عن البرنامج',
        'stages' => 'المراحل',
        'courses' => 'الدورات',
        'prizes' => 'الجوائز',
        'conditions' => 'شروط التقديم',
        'faq' => 'الأسئلة الشائعة',
    ];
@endphp
<header class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ asset('images/madarij-mark.png') }}" alt="شعار مدارج" width="75" height="56" class="h-14 w-auto">
            <span class="hidden border-s border-line ps-4 leading-tight md:block">
                <span class="block font-display text-xl font-bold text-brand">{{ config('madarij.title') }}</span>
                <span class="mt-1 block text-sm text-muted">{{ config('madarij.organization.presidency') }}</span>
            </span>
            <span class="sr-only md:hidden">{{ config('madarij.title') }}</span>
        </a>

        <nav aria-label="أقسام الصفحة" class="hidden xl:block">
            <ul class="flex items-center gap-0.5 text-base text-muted">
                @foreach ($sections as $id => $label)
                    <li><a href="{{ route('home') }}#{{ $id }}" class="nav-link block rounded-lg px-3 py-2.5 hover:text-brand">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-2">
            @auth
                <a href="{{ route('dashboard') }}" class="inline-flex min-h-12 items-center rounded-xl px-5 text-base font-semibold text-brand transition-colors hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white">صفحتي</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="inline-flex min-h-12 items-center rounded-xl px-5 text-base font-semibold text-brand transition-colors hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white">خروج</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center rounded-xl px-5 text-base font-semibold text-brand transition-colors hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white">دخول</a>
                <a href="{{ route('apply') }}" class="inline-flex min-h-12 items-center rounded-xl bg-brand px-6 text-base font-semibold text-white hover:bg-brand-2">سجّلي الآن</a>
            @endauth

            {{-- Section menu for narrow screens; <details> needs no JavaScript. --}}
            <details class="group relative xl:hidden">
                <summary class="inline-flex min-h-12 min-w-12 cursor-pointer list-none items-center justify-center rounded-xl border border-line text-brand hover:bg-cream" aria-label="أقسام الصفحة">
                    <svg class="size-5 group-open:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg class="hidden size-5 group-open:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </summary>
                <nav aria-label="أقسام الصفحة" class="absolute end-0 top-full mt-2 w-56 rounded-2xl border border-line bg-white p-2 shadow-lg">
                    <ul class="text-base text-ink">
                        @foreach ($sections as $id => $label)
                            <li><a href="{{ route('home') }}#{{ $id }}" class="flex min-h-11 items-center rounded-lg px-3 hover:bg-cream hover:text-brand">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            </details>
        </div>
    </div>
</header>
