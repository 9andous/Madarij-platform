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
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-5 sm:py-4">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-3">
            <img src="{{ asset('images/madarij-mark.png') }}" alt="شعار مدارج" width="75" height="56" class="h-11 w-auto sm:h-14">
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

        @php
            // Compact on phones so the row never wraps; full size from sm up.
            $account = 'inline-flex min-h-11 items-center whitespace-nowrap rounded-xl px-3 text-sm font-semibold text-brand transition-colors hover:bg-brand hover:text-white focus-visible:bg-brand focus-visible:text-white sm:min-h-12 sm:px-5 sm:text-base';
        @endphp
        <div class="flex items-center gap-1.5 sm:gap-2">
            @auth
                <a href="{{ route('dashboard') }}" class="{{ $account }}">صفحتي</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="{{ $account }}">خروج</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="{{ $account }}">دخول</a>
                <a href="{{ route('apply') }}" class="inline-flex min-h-11 items-center whitespace-nowrap rounded-xl bg-brand px-4 text-sm font-semibold text-white hover:bg-brand-2 sm:min-h-12 sm:px-6 sm:text-base">سجّلي الآن</a>
            @endauth

            {{-- Section menu for narrow screens; <details> needs no JavaScript. --}}
            <details class="group relative xl:hidden" data-menu>
                <summary class="inline-flex min-h-11 min-w-11 cursor-pointer list-none items-center justify-center rounded-xl border border-line text-brand transition-colors hover:border-brand hover:bg-brand hover:text-white group-open:border-brand group-open:bg-brand group-open:text-white sm:min-h-12 sm:min-w-12" aria-label="أقسام الصفحة">
                    <svg class="size-5 group-open:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg class="hidden size-5 group-open:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </summary>
                <nav aria-label="أقسام الصفحة" class="menu-panel bg-pattern bg-pattern-light absolute end-0 top-full mt-3 w-[min(18rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border-t-4 border-gold-bright bg-linear-to-b from-brand to-brand-deep text-white shadow-2xl">
                    <p class="px-5 pt-5 text-xs font-semibold tracking-wide text-gold-bright">أقسام الصفحة</p>
                    <ul class="mt-2 px-2 text-base">
                        @foreach ($sections as $id => $label)
                            <li>
                                <a href="{{ route('home') }}#{{ $id }}" class="group/item flex min-h-12 items-center gap-3 rounded-xl px-3 text-white/90 transition hover:bg-white/10 hover:text-white focus-visible:bg-white/10 active:bg-white/15">
                                    <span class="bullet-diamond shrink-0 bg-gold-bright transition-transform group-hover/item:scale-125" aria-hidden="true"></span>
                                    <span class="transition-transform group-hover/item:-translate-x-1">{{ $label }}</span>
                                    <svg class="ms-auto size-4 text-gold-bright opacity-0 transition-opacity group-hover/item:opacity-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-3 flex items-center gap-3 border-t border-white/15 bg-black/10 px-5 py-4">
                        <span class="inline-flex shrink-0 rounded-xl bg-white p-2">
                            <img src="{{ asset('images/madarij-mark.png') }}" alt="" width="56" height="42" class="h-9 w-auto">
                        </span>
                        <span class="text-sm leading-snug font-semibold text-white/90">{{ config('madarij.title') }}</span>
                    </div>
                </nav>
            </details>
        </div>
    </div>
</header>
