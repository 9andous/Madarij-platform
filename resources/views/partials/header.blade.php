@php
    $sections = [
        'about' => 'عن البرنامج',
        'stages' => 'المراحل',
        'courses' => 'الدورات',
        'prizes' => 'الجوائز',
        'conditions' => 'شروط التقديم',
        'faq' => 'الأسئلة الشائعة',
    ];
    $org = config('madarij.organization');
@endphp
{{-- Top bar: who runs the program. --}}
<div class="bg-brand-deep text-[13px] text-[#d9e3df]">
    <div class="wrap flex min-h-[38px] items-center justify-between gap-4 py-1.5">
        <p>{{ $org['presidency'] }}</p>
        <p class="hidden items-center gap-2.5 lg:flex">
            {{ $org['agency'] }}
            <span class="size-[5px] rotate-45 bg-gold-bright" aria-hidden="true"></span>
            <b class="font-medium text-gold-bright">{{ $org['library'] }}</b>
        </p>
    </div>
</div>

<header class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur-md">
    <div class="wrap flex h-[72px] items-center justify-between gap-5 sm:h-[84px]">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-4">
            <img src="{{ asset('images/madarij-mark.png') }}" alt="شعار مدارج" width="180" height="135" class="h-11 w-auto sm:h-[52px]">
            <span class="hidden border-s border-line ps-4 leading-snug sm:block">
                <span class="block font-display text-lg font-bold text-brand">{{ config('madarij.title') }}</span>
            </span>
            <span class="sr-only sm:hidden">{{ config('madarij.title') }}</span>
        </a>

        <nav aria-label="أقسام الصفحة" class="hidden min-[1320px]:block">
            <ul class="flex items-center gap-0.5 text-[14.5px] text-muted">
                @foreach ($sections as $id => $label)
                    <li><a href="{{ route('home') }}#{{ $id }}" class="nav-link block rounded-lg px-3 py-2 whitespace-nowrap hover:text-brand">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="flex items-center gap-1.5 sm:gap-2">
            @auth
                <a href="{{ route('dashboard') }}" class="lbtn lbtn-ghost min-h-11 px-3 text-sm sm:min-h-12 sm:px-5 sm:text-[15px]">صفحتي</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="lbtn lbtn-ghost min-h-11 cursor-pointer px-3 text-sm sm:min-h-12 sm:px-5 sm:text-[15px]">خروج</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="lbtn lbtn-ghost min-h-11 px-3 text-sm sm:min-h-12 sm:px-5 sm:text-[15px]">دخول</a>
                <a href="{{ route('apply') }}" class="lbtn lbtn-primary min-h-11 px-4 text-sm sm:min-h-12 sm:px-6 sm:text-[15px]">سجّلي الآن</a>
            @endauth

            {{-- Section menu for narrow screens; <details> needs no JavaScript. --}}
            <details class="group relative min-[1320px]:hidden" data-menu>
                <summary class="inline-flex min-h-11 min-w-11 sm:min-h-12 sm:min-w-12 cursor-pointer list-none items-center justify-center rounded-xl border border-line text-brand transition-colors hover:border-brand hover:bg-brand hover:text-white group-open:border-brand group-open:bg-brand group-open:text-white" aria-label="أقسام الصفحة">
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
                    </div>
                </nav>
            </details>
        </div>
    </div>
</header>
