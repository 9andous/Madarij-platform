@php
    $m = config('madarij');
    $cohort = \App\Models\Cohort::current();
    $year = $cohort?->hijri_year;
@endphp
<footer class="bg-pattern bg-pattern-light mt-16 bg-brand text-white">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 py-12 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr]">
        <div>
            <a href="{{ route('home') }}" class="inline-flex rounded-2xl bg-white p-3">
                <img src="{{ asset('images/madarij-mark.png') }}" alt="شعار مدارج" width="56" height="42" class="h-10 w-auto">
            </a>
            <p class="mt-4 font-display text-lg font-semibold">{{ $m['title'] }}</p>
            <p class="mt-2 text-sm leading-relaxed text-white/80">{{ $m['name'] }} · رحلة علمية لإعداد الباحثات</p>
        </div>

        <nav aria-labelledby="footer-program">
            <h2 id="footer-program" class="font-display text-base font-semibold text-white">عن البرنامج</h2>
            <span class="mt-2 block h-0.5 w-8 rounded-full bg-gold-bright" aria-hidden="true"></span>
            <ul class="mt-4 space-y-2 text-sm text-white/80">
                <li><a href="{{ route('home') }}#about" class="hover:text-white hover:underline">عن البرنامج</a></li>
                <li><a href="{{ route('home') }}#stages" class="hover:text-white hover:underline">المراحل</a></li>
                <li><a href="{{ route('home') }}#courses" class="hover:text-white hover:underline">الدورات</a></li>
                <li><a href="{{ route('home') }}#prizes" class="hover:text-white hover:underline">الجوائز</a></li>
                <li><a href="{{ route('home') }}#conditions" class="hover:text-white hover:underline">شروط التقديم</a></li>
            </ul>
        </nav>

        <nav aria-labelledby="footer-platform">
            <h2 id="footer-platform" class="font-display text-base font-semibold text-white">المنصة</h2>
            <span class="mt-2 block h-0.5 w-8 rounded-full bg-gold-bright" aria-hidden="true"></span>
            <ul class="mt-4 space-y-2 text-sm text-white/80">
                @auth
                    <li><a href="{{ route('dashboard') }}" class="hover:text-white hover:underline">صفحتي</a></li>
                @else
                    <li><a href="{{ route('login') }}" class="hover:text-white hover:underline">الدخول إلى المنصة</a></li>
                    <li><a href="{{ route('apply') }}" class="hover:text-white hover:underline">التقديم على البرنامج</a></li>
                @endauth
                <li><a href="{{ route('home') }}#faq" class="hover:text-white hover:underline">الأسئلة الشائعة</a></li>
                @if ($cohort?->guide_path)
                    <li><a href="{{ route('guide') }}" class="hover:text-white hover:underline">الدليل الإرشادي</a></li>
                @endif
                <li><a href="{{ route('privacy') }}" class="hover:text-white hover:underline">الخصوصية وشروط الاستخدام</a></li>
            </ul>
        </nav>

        <div>
            <h2 class="font-display text-base font-semibold text-white">التواصل</h2>
            <span class="mt-2 block h-0.5 w-8 rounded-full bg-gold-bright" aria-hidden="true"></span>
            <ul class="mt-4 space-y-2 text-sm text-white/80">
                <li>{{ $m['organization']['agency'] }}</li>
                <li>{{ $m['organization']['library'] }} · عن بُعد عبر منصة مدارج</li>
                <li>
                    <a href="mailto:{{ $m['contact_email'] }}" class="font-medium text-white underline underline-offset-4" dir="ltr">{{ $m['contact_email'] }}</a>
                </li>
            </ul>
        </div>
    </div>

    <div class="border-t border-white/15">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-5 py-5 text-center text-xs text-white/70 sm:flex-row sm:text-start">
            <p>جميع الحقوق محفوظة لـ{{ $m['organization']['presidency'] }}@if ($year) · {{ $year }}هـ@endif</p>
            <p>{{ $m['organization']['agency'] }}</p>
        </div>
    </div>
</footer>
