@extends('layouts.app')

@section('content')
    @php
        $m = config('madarij');
        $applyUrl = route('apply');
    @endphp

    {{-- Hero --}}
    <section class="bg-pattern border-b border-line bg-cream">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-5 py-14 lg:grid-cols-[1.2fr_1fr] lg:py-20">
            <div>
                <p class="text-sm font-medium text-gold">{{ $m['organization']['presidency'] }}</p>
                <p class="mt-1 text-sm text-muted">{{ $m['organization']['agency'] }} · {{ $m['organization']['library'] }}</p>
                <h1 class="mt-6 text-3xl leading-snug font-bold sm:text-4xl">{{ $m['title'] }}</h1>
                <p class="mt-5 max-w-xl text-lg leading-relaxed text-ink">{{ $m['tagline'] }}</p>

                <ul class="mt-6 flex flex-wrap gap-2 text-sm" aria-label="مزايا مختصرة">
                    <li class="rounded-full border border-line bg-white px-4 py-1.5 text-brand">خمس مراحل</li>
                    <li class="rounded-full border border-line bg-white px-4 py-1.5 text-brand">عن بُعد عبر منصة مدارج</li>
                    <li class="rounded-full border border-line bg-white px-4 py-1.5 text-brand">مجاني بالكامل</li>
                </ul>

                @php($tz = 'Asia/Riyadh')
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    @if ($applicationState === 'open')
                        <a href="{{ $applyUrl }}" class="inline-flex min-h-12 items-center rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">سجّلي الآن</a>
                    @elseif ($applicationState === 'closed')
                        <span class="inline-flex min-h-12 items-center rounded-xl bg-mist px-7 font-semibold text-muted">انتهى التقديم</span>
                    @endif
                    <a href="#conditions" class="inline-flex min-h-12 items-center rounded-xl border border-brand px-6 font-medium text-brand hover:bg-white">شروط التقديم</a>
                </div>

                <p class="mt-6 text-sm text-muted">
                    @switch ($applicationState)
                        @case ('upcoming')
                            يُفتح التسجيل في <span dir="ltr">{{ $cohort->application_opens_at->timezone($tz)->format('Y-m-d H:i') }}</span> بتوقيت مكة المكرمة، ويستمر {{ $m['application']['duration_label'] }} أو حتى اكتمال {{ $cohort->application_cap }} متقدمة.
                            @break
                        @case ('open')
                            التقديم مفتوح حتى <span dir="ltr">{{ $cohort->application_closes_at->timezone($tz)->format('Y-m-d H:i') }}</span> بتوقيت مكة المكرمة، أو حتى اكتمال {{ $cohort->application_cap }} متقدمة.
                            @break
                        @case ('closed')
                            انتهى التقديم لهذه الدفعة، وتُعلن النتائج للمتقدمات عبر المنصة والبريد.
                            @break
                        @default
                            التقديم مدته {{ $m['application']['duration_label'] }}، ويُعلن موعد فتحه هنا قريباً.
                    @endswitch
                </p>
            </div>

            <div class="flex justify-center">
                <div class="flex aspect-square w-72 items-center justify-center rounded-full border-4 border-gold-bright/40 bg-white shadow-sm ring-8 ring-white/60 sm:w-96">
                    <img src="{{ asset('images/madarij-logo.png') }}" alt="شعار برنامج مدارج لإعداد الباحثات" width="360" height="271" class="w-52 sm:w-72">
                </div>
            </div>
        </div>
    </section>

    {{-- Verse --}}
    <section id="about" class="scroll-mt-24 mx-auto max-w-4xl px-5 py-14 text-center">
        <p class="reveal font-display text-2xl leading-loose text-brand">﴿يَرْفَعِ اللَّهُ الَّذِينَ آمَنُوا مِنكُمْ وَالَّذِينَ أُوتُوا الْعِلْمَ دَرَجَاتٍ﴾</p>
        <p class="mt-3 text-sm text-muted">سورة المجادلة، الآية 11 — ومن هذا المعنى استمدّ البرنامج اسمه: درجةً بعد درجة</p>
    </section>

    {{-- Key numbers --}}
    <section class="bg-pattern bg-pattern-light bg-brand text-white" aria-labelledby="funnel-title">
        <div class="mx-auto max-w-6xl px-5 py-12">
            <h2 id="funnel-title" class="text-center font-display text-xl font-bold text-white sm:text-2xl">رحلة القبول: من {{ $m['funnel'][0]['count'] }} متقدمة إلى {{ last($m['funnel'])['count'] }} فائزات</h2>
            <p class="mt-2 text-center text-sm text-white/75">كل درجة في السلّم مرحلة اختيار</p>
            <dl class="reveal mt-8 grid grid-cols-2 gap-px overflow-hidden rounded-2xl bg-white/15 md:grid-cols-3 lg:grid-cols-6">
                @foreach ($m['funnel'] as $step)
                    <div class="flex flex-col-reverse items-center justify-end bg-brand px-4 py-6 text-center">
                        <dt class="mt-2 text-sm leading-relaxed text-white/80">{{ $step['label'] }}</dt>
                        <dd class="font-display text-4xl font-bold text-gold-bright">{{ number_format($step['count']) }}</dd>
                    </div>
                @endforeach
                <div class="flex flex-col-reverse items-center justify-end bg-brand px-4 py-6 text-center">
                    <dt class="mt-2 text-sm leading-relaxed text-white/80">دورات تدريبية عن بُعد</dt>
                    <dd class="font-display text-4xl font-bold text-gold-bright">{{ count($m['courses']) }}</dd>
                </div>
                <div class="flex flex-col-reverse items-center justify-end bg-brand px-4 py-6 text-center">
                    <dt class="mt-2 text-sm leading-relaxed text-white/80">مراحل من التقديم إلى التكريم</dt>
                    <dd class="font-display text-4xl font-bold text-gold-bright">{{ count($m['stages']) }}</dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- Stages --}}
    <section id="stages" class="scroll-mt-24 border-y border-line bg-white" aria-labelledby="stages-title">
        <div class="mx-auto max-w-6xl px-5 py-14">
            <h2 id="stages-title" class="section-title">المراحل الخمس</h2>
            <ol class="reveal-stagger mt-8 grid gap-4 md:grid-cols-5">
                @foreach ($m['stages'] as $i => $stage)
                    <li class="reveal rounded-2xl border border-line bg-paper p-5">
                        <span class="inline-flex size-9 items-center justify-center rounded-full bg-brand font-display font-semibold text-white">{{ $i + 1 }}</span>
                        <h3 class="mt-3 font-semibold">{{ $stage['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $stage['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Courses --}}
    <section id="courses" class="scroll-mt-24 mx-auto max-w-6xl px-5 py-14" aria-labelledby="courses-title">
        <h2 id="courses-title" class="section-title">ثماني دورات، درجةً بعد درجة</h2>
        <p class="reveal mt-2 text-sm text-muted">تُقام عن بُعد عبر زوم، ويُسجَّل الحضور والتقييم من المنصة برمز كل لقاء</p>
        <ol class="reveal-stagger mt-8 grid gap-4 md:grid-cols-2">
            @foreach ($m['courses'] as $i => $course)
                <li class="reveal card-hover group flex gap-4 rounded-2xl border border-line bg-white p-5 hover:border-gold-bright/60">
                    <span class="card-badge inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-gold-soft font-display font-semibold text-gold group-hover:bg-gold group-hover:text-white">{{ $i + 1 }}</span>
                    <div>
                        <h3 class="font-semibold leading-relaxed">{{ $course['title'] }}</h3>
                        <p class="mt-1 text-sm text-muted">{{ $course['trainer'] }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Features and prizes --}}
    <section id="prizes" class="scroll-mt-24 border-y border-line bg-white" aria-labelledby="prizes-title">
        <div class="mx-auto max-w-6xl px-5 py-14">
            <h2 id="prizes-title" class="section-title">مميزات البرنامج وجوائزه</h2>
            <ul class="reveal-stagger mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($m['features'] as $feature)
                    <li class="reveal card-hover rounded-xl border border-line bg-paper px-5 py-4 text-ink hover:border-gold-bright/60 hover:bg-white">{{ $feature }}</li>
                @endforeach
            </ul>
            <ol class="reveal-stagger mt-10 grid gap-4 sm:grid-cols-3">
                @foreach ($m['prizes'] as $prize)
                    <li class="reveal rounded-2xl border border-honey-300 bg-linear-to-b from-honey-50 to-honey-100 p-6 text-center">
                        <p class="font-semibold text-brand">{{ $prize['place'] }}</p>
                        <p class="mt-2 font-display text-3xl font-bold text-honey-600">{{ number_format($prize['amount']) }} <span class="text-base font-medium text-honey-700">ريال</span></p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Conditions, fields and seats --}}
    <section id="conditions" class="scroll-mt-24 mx-auto max-w-6xl px-5 py-14" aria-labelledby="conditions-title">
        <div class="grid gap-10 lg:grid-cols-2">
            <div>
                <h2 id="conditions-title" class="section-title">شروط التقديم</h2>
                <ul class="reveal-stagger mt-6 space-y-3">
                    @foreach ($m['conditions'] as $condition)
                        <li class="reveal flex gap-3 leading-relaxed">
                            <span class="bullet-diamond mt-2.5 shrink-0" aria-hidden="true"></span>
                            <span>{{ $condition }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2 class="section-title">المجالات البحثية</h2>
                <ul class="reveal mt-6 flex flex-wrap gap-2">
                    @foreach ($m['fields'] as $field)
                        <li class="rounded-full border border-line bg-white px-4 py-2 text-sm text-brand">{{ $field }}</li>
                    @endforeach
                </ul>

                <h2 class="section-title mt-10">توزيع المقاعد المئتين</h2>
                <p class="reveal mt-2 text-sm text-muted">يُختار الأعلى درجة في كل فئة</p>
                <ul class="reveal-stagger mt-6 grid grid-cols-2 gap-3">
                    @foreach ($m['seats'] as $seat)
                        <li class="reveal rounded-xl border border-line bg-white p-4 text-center">
                            <p class="font-display text-2xl font-bold text-brand">{{ $seat['count'] }}</p>
                            <p class="mt-1 text-sm text-muted">{{ $seat['label'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section id="faq" class="scroll-mt-24 mx-auto max-w-4xl px-5 pb-6" aria-labelledby="faq-title">
        <h2 id="faq-title" class="section-title">الأسئلة الشائعة</h2>
        <div class="reveal-stagger mt-6 space-y-3">
            @foreach (\App\Models\Faq::forHome() as $item)
                <details class="reveal group rounded-xl border border-line bg-white px-5 py-4">
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand">
                        {{ $item['q'] }}
                        <span class="text-xl text-gold group-open:rotate-45" aria-hidden="true">+</span>
                    </summary>
                    <p class="mt-3 leading-relaxed text-ink">{{ $item['a'] }}</p>
                </details>
            @endforeach
        </div>
        @if (\App\Models\Cohort::current()?->guide_path)
            <a href="{{ route('guide') }}" class="mt-6 inline-flex min-h-11 items-center rounded-xl border border-brand px-5 font-medium text-brand hover:bg-white">تنزيل الدليل الإرشادي (PDF)</a>
        @endif
    </section>
@endsection
