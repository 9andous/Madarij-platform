@extends('layouts.app')

@section('content')
    @php
        $m = config('madarij');
        $applyUrl = route('apply');
        $org = $m['organization'];
        $chevron = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>';
    @endphp

    {{-- Hero: text beside the logo emblem, as in the design handoff. --}}
    <section id="about" class="hero scroll-mt-24" aria-labelledby="hero-title">
        <div class="wrap hero-inner">
            <div>
                <p class="hero-eyebrow">{{ $org['agency'] }} · {{ $org['library'] }}</p>
                <h1 id="hero-title">برنامج <em>«{{ $m['name'] }}»</em><br>لإعداد الباحثات</h1>
                <p class="hero-lead">{{ $m['tagline'] }}</p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @if ($applicationState === 'open')
                        <a href="{{ $applyUrl }}" class="lbtn lbtn-primary lbtn-lg">سجّلي الآن {!! $chevron !!}</a>
                    @elseif ($applicationState === 'closed')
                        <span class="lbtn lbtn-disabled lbtn-lg">انتهى التقديم</span>
                    @endif
                    <a href="#conditions" class="lbtn lbtn-outline lbtn-lg">شروط التقديم</a>
                </div>

                <p class="hero-notice"><span class="hero-dot" aria-hidden="true"></span><span>@include('partials.application-notice')</span></p>
            </div>

            <div class="emblem" aria-hidden="true">
                <div class="disc"></div><div class="disc d2"></div><div class="disc d3"></div>
                <div class="logo-card"><img src="{{ asset('images/madarij-mark.png') }}" alt="" width="180" height="135"></div>
            </div>
        </div>
    </section>

    {{-- Verse --}}
    <section class="border-b border-line bg-white py-16 text-center">
        <div class="wrap">
            <div class="verse-orn" aria-hidden="true"><span></span><i></i><span></span></div>
            <blockquote class="reveal font-display text-[clamp(24px,3vw,36px)] leading-loose text-brand">﴿يَرْفَعِ اللَّهُ الَّذِينَ آمَنُوا مِنكُمْ وَالَّذِينَ أُوتُوا الْعِلْمَ دَرَجَاتٍ﴾</blockquote>
            <p class="mt-2.5 text-sm text-muted"><b class="font-semibold text-gold-deep">سورة المجادلة، الآية 11</b> — ومن هذا المعنى استمدّ البرنامج اسمه: درجةً بعد درجة</p>
        </div>
    </section>

    {{-- Selection funnel --}}
    <section class="landing-section on-dark bg-pattern bg-pattern-light pattern-soft bg-brand text-white" aria-labelledby="funnel-title">
        <div class="wrap">
            <div class="sec-head reveal">
                <span class="kicker">رحلة القبول</span>
                <h2 id="funnel-title">من {{ $m['funnel'][0]['count'] }} متقدمة إلى {{ last($m['funnel'])['count'] }} فائزات</h2>
                <p>كل درجة في السلّم مرحلة اختيار</p>
            </div>
            <dl class="ladder reveal">
                @foreach ($m['funnel'] as $i => $step)
                    <div class="rung">
                        <span class="rung-idx" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                        <dt>{{ $step['label'] }}</dt>
                        <dd class="order-first">{{ number_format($step['count']) }}</dd>
                    </div>
                @endforeach
                <div class="rung"><dt>دورات تدريبية عن بُعد</dt><dd class="order-first">{{ count($m['courses']) }}</dd></div>
                <div class="rung"><dt>مراحل من التقديم إلى التكريم</dt><dd class="order-first">{{ count($m['stages']) }}</dd></div>
            </dl>
        </div>
    </section>

    {{-- Stages --}}
    <section id="stages" class="landing-section" aria-labelledby="stages-title">
        <div class="wrap">
            <div class="sec-head center reveal">
                <span class="kicker">مسار البرنامج</span>
                <h2 id="stages-title">المراحل الخمس</h2>
            </div>
            <ol class="stages reveal">
                @foreach ($m['stages'] as $i => $stage)
                    <li class="stage">
                        <div class="stage-num"><span>{{ $i + 1 }}</span></div>
                        <div class="stage-card">
                            <h3 class="mb-2.5 text-[17.5px] font-bold">{{ $stage['title'] }}</h3>
                            <p class="text-[14.5px] leading-relaxed text-muted">{{ $stage['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Courses --}}
    <section id="courses" class="landing-section border-y border-line bg-cream-2" aria-labelledby="courses-title">
        <div class="wrap">
            <div class="sec-head reveal">
                <span class="kicker">الدورات التدريبية</span>
                <h2 id="courses-title">ثماني دورات، درجةً بعد درجة</h2>
                <p>تُقام عن بُعد عبر زوم، ويُسجَّل الحضور والتقييم من المنصة برمز كل لقاء</p>
            </div>
            <ol class="courses-grid reveal">
                @foreach ($m['courses'] as $i => $course)
                    <li class="course">
                        <span class="course-n">{{ sprintf('%02d', $i + 1) }}</span>
                        <div>
                            <h3 class="text-[17px] leading-relaxed font-semibold">{{ $course['title'] }}</h3>
                            <p class="course-by">{{ $course['trainer'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Features and prizes --}}
    <section id="prizes" class="landing-section" aria-labelledby="prizes-title">
        <div class="wrap">
            <div class="sec-head reveal">
                <span class="kicker">لماذا مدارج</span>
                <h2 id="prizes-title">مميزات البرنامج وجوائزه</h2>
            </div>
            <div class="grid items-start gap-14 lg:grid-cols-[1fr_1.05fr]">
                <ul class="reveal grid gap-3 sm:grid-cols-2">
                    @foreach ($m['features'] as $feature)
                        <li class="flex items-center gap-3.5 rounded-md border border-line bg-white p-[18px] text-[15px] leading-relaxed font-medium">
                            <span class="feature-icon" aria-hidden="true"></span>{{ $feature }}
                        </li>
                    @endforeach
                </ul>

                <div class="reveal bg-pattern bg-pattern-light pattern-soft overflow-hidden rounded-lg bg-brand-deep px-5 pt-9 sm:px-8 text-white">
                    <h3 class="text-xl font-semibold text-white">جوائز البحوث الفائزة</h3>
                    <p class="mt-1.5 mb-8 text-sm text-[#b8c9c2]">تُمنح لأفضل ثلاثة بحوث بعد التحكيم</p>
                    {{-- Podium order: second, first, third. --}}
                    <ol class="podium">
                        @foreach ([1, 0, 2] as $place)
                            @php $prize = $m['prizes'][$place]; @endphp
                            <li class="pod-{{ $place + 1 }} text-center">
                                <p class="mb-3 text-sm text-[#d4e0db]">{{ $prize['place'] }}</p>
                                <p class="pod-base"><span class="pod-amt">{{ number_format($prize['amount']) }}</span><small class="text-xs font-medium sm:text-sm">ريال</small></p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- Conditions, fields and seats --}}
    <section id="conditions" class="landing-section border-y border-line bg-cream-2" aria-labelledby="conditions-title">
        <div class="wrap grid gap-7 lg:grid-cols-[1.1fr_1fr]">
            <div class="reveal rounded-lg border border-line bg-white p-7 sm:p-9">
                <h2 id="conditions-title" class="diamond mb-6 flex items-center gap-3 text-[26px] font-bold">شروط التقديم</h2>
                <ul>
                    @foreach ($m['conditions'] as $condition)
                        <li class="flex gap-3.5 border-b border-dashed border-line py-3.5 text-[15.5px] leading-relaxed first:pt-0 last:border-b-0 last:pb-0">
                            <svg class="mt-0.5 size-[22px] shrink-0 text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 12.5l2.5 2.5L16 9.5"/></svg>
                            {{ $condition }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="reveal rounded-lg border border-line bg-white p-7 sm:p-9">
                <h2 class="diamond mb-6 flex items-center gap-3 text-[26px] font-bold">المجالات البحثية</h2>
                <ul class="flex flex-wrap gap-2.5">
                    @foreach ($m['fields'] as $field)
                        <li class="rounded-md border border-line bg-paper px-4 py-2 text-[14.5px] font-medium text-brand transition-colors hover:border-gold-bright hover:bg-gold-soft">{{ $field }}</li>
                    @endforeach
                </ul>

                @php
                    $seats = $m['seats'];
                    $seatColors = ['bg-brand', 'bg-brand-2', 'bg-gold-bright', 'bg-seat-4'];
                    $seatFills = ['fill-brand', 'fill-brand-2', 'fill-gold-bright', 'fill-seat-4'];
                    $gap = 2;
                    $x = 0;
                    $barWidth = collect($seats)->sum('count') + $gap * (count($seats) - 1);
                @endphp
                <h2 class="diamond mt-9 mb-1 flex items-center gap-3 text-[26px] font-bold">توزيع المقاعد المئتين</h2>
                <p class="mb-4 text-sm text-muted">يُختار الأعلى درجة في كل فئة</p>
                {{-- Widths as SVG attributes: inline styles are blocked by the CSP. --}}
                <svg class="mb-5 block h-3 w-full" viewBox="0 0 {{ $barWidth }} 14" preserveAspectRatio="none" aria-hidden="true">
                    @foreach ($seats as $i => $seat)
                        <rect class="{{ $seatFills[$i] ?? 'fill-brand' }}" x="{{ $x }}" y="0" width="{{ $seat['count'] }}" height="14"/>
                        @php $x += $seat['count'] + $gap; @endphp
                    @endforeach
                </svg>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($seats as $i => $seat)
                        <li class="flex items-center gap-3.5 rounded-md border border-line px-4 py-3.5">
                            <span class="size-3 shrink-0 rounded-[3px] {{ $seatColors[$i] ?? 'bg-brand' }}" aria-hidden="true"></span>
                            <b class="font-display text-[26px] leading-none font-bold text-brand">{{ $seat['count'] }}</b>
                            <span class="text-sm text-muted">{{ $seat['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- FAQ and closing call --}}
    <section id="faq" class="landing-section pb-4" aria-labelledby="faq-title">
        <div class="wrap">
            <div class="sec-head center reveal">
                <span class="kicker">إجابات سريعة</span>
                <h2 id="faq-title">الأسئلة الشائعة</h2>
            </div>
            <div class="reveal mx-auto max-w-[820px] space-y-3">
                @foreach (\App\Models\Faq::forHome() as $item)
                    <details class="faq-item group" @if ($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-6 py-5 font-display text-[17px] font-semibold text-brand">
                            {{ $item['q'] }}
                            <span class="faq-pm" aria-hidden="true"></span>
                        </summary>
                        <p class="px-6 pb-6 text-[15.5px] leading-relaxed text-muted">{{ $item['a'] }}</p>
                    </details>
                @endforeach
                @if (\App\Models\Cohort::current()?->guide_path)
                    <a href="{{ route('guide') }}" class="lbtn lbtn-primary mt-3">تنزيل الدليل الإرشادي (PDF)</a>
                @endif
            </div>

            <div class="reveal on-dark bg-pattern bg-pattern-light pattern-soft mt-22 flex flex-col items-start justify-between gap-8 overflow-hidden rounded-lg bg-brand px-9 py-10 text-white lg:flex-row lg:items-center lg:px-13 lg:py-12">
                <div>
                    <h2 class="text-[26px] font-bold text-white">{{ $m['title'] }}</h2>
                    <p class="mt-1.5 text-[#c8d6d0]">@include('partials.application-notice')</p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2.5">
                    @if ($applicationState === 'open')
                        <a href="{{ $applyUrl }}" class="lbtn lbtn-gold">سجّلي الآن {!! $chevron !!}</a>
                    @else
                        <a href="#conditions" class="lbtn lbtn-gold">شروط التقديم {!! $chevron !!}</a>
                    @endif
                    @auth
                        <a href="{{ route('dashboard') }}" class="lbtn lbtn-outline-light">صفحتي</a>
                    @else
                        <a href="{{ route('login') }}" class="lbtn lbtn-outline-light">دخول</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>
@endsection
