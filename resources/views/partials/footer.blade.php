@php
    $m = config('madarij');
    $cohort = \App\Models\Cohort::current();
    $year = $cohort?->hijri_year;
    $link = 'transition-colors hover:text-gold-bright';
    $heading = 'diamond mb-[18px] flex items-center gap-2.5 font-display text-[15px] font-semibold text-white';
@endphp
<footer class="bg-pattern bg-pattern-light pattern-soft mt-16 bg-brand-deep text-[14.5px] text-[#c8d6d0]">
    <div class="wrap grid gap-10 pt-18 pb-14 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.3fr]">
        <div>
            <a href="{{ route('home') }}" class="mb-[18px] grid size-[68px] place-items-center rounded-2xl bg-white">
                <img src="{{ asset('images/madarij-mark.png') }}" alt="شعار مدارج" width="180" height="135" class="w-[54px]">
            </a>
            <p class="mb-1.5 font-display text-lg font-semibold text-white">{{ $m['title'] }}</p>
            <p>{{ $m['name'] }} · رحلة علمية لإعداد الباحثات</p>
        </div>

        <nav aria-labelledby="footer-program">
            <h2 id="footer-program" class="{{ $heading }}">عن البرنامج</h2>
            <ul class="space-y-2.5">
                <li><a href="{{ route('home') }}#about" class="{{ $link }}">عن البرنامج</a></li>
                <li><a href="{{ route('home') }}#stages" class="{{ $link }}">المراحل</a></li>
                <li><a href="{{ route('home') }}#courses" class="{{ $link }}">الدورات</a></li>
                <li><a href="{{ route('home') }}#prizes" class="{{ $link }}">الجوائز</a></li>
                <li><a href="{{ route('home') }}#conditions" class="{{ $link }}">شروط التقديم</a></li>
            </ul>
        </nav>

        <nav aria-labelledby="footer-platform">
            <h2 id="footer-platform" class="{{ $heading }}">المنصة</h2>
            <ul class="space-y-2.5">
                @auth
                    <li><a href="{{ route('dashboard') }}" class="{{ $link }}">صفحتي</a></li>
                @else
                    <li><a href="{{ route('login') }}" class="{{ $link }}">الدخول إلى المنصة</a></li>
                    <li><a href="{{ route('apply') }}" class="{{ $link }}">التقديم على البرنامج</a></li>
                @endauth
                <li><a href="{{ route('home') }}#faq" class="{{ $link }}">الأسئلة الشائعة</a></li>
                @if ($cohort?->guide_path)
                    <li><a href="{{ route('guide') }}" class="{{ $link }}">الدليل الإرشادي</a></li>
                @endif
                <li><a href="{{ route('privacy') }}" class="{{ $link }}">الخصوصية وشروط الاستخدام</a></li>
            </ul>
        </nav>

        <div>
            <h2 class="{{ $heading }}">التواصل</h2>
            <ul class="space-y-2.5">
                <li>{{ $m['organization']['agency'] }}</li>
                <li>{{ $m['organization']['library'] }} · عن بُعد عبر منصة مدارج</li>
            </ul>
            <a href="mailto:{{ $m['contact_email'] }}" class="mt-3 inline-block border-b border-gold-bright/40 font-semibold text-gold-bright hover:border-gold-bright" dir="ltr">{{ $m['contact_email'] }}</a>
        </div>
    </div>

    <div class="border-t border-white/10">
        <div class="wrap flex flex-col justify-between gap-2 py-5 text-[13px] text-[#9fb4ac] sm:flex-row">
            <p>جميع الحقوق محفوظة لـ{{ $m['organization']['presidency'] }}@if ($year) · {{ $year }}هـ@endif</p>
            <p>{{ $m['organization']['agency'] }}</p>
        </div>
    </div>
</footer>
