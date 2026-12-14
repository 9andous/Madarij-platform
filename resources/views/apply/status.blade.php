@extends('layouts.app')

@section('title', 'حالة الطلب')

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-16">
        @if (session('status'))
            <p class="mb-6 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif
        <h1 class="text-2xl font-bold">حالة طلبكِ</h1>
        <dl class="mt-6 grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-muted">رقم الطلب</dt>
                <dd class="mt-1 font-display text-lg font-semibold text-brand" dir="ltr">{{ $application->reference }}</dd>
            </div>
            <div>
                <dt class="text-sm text-muted">تاريخ الإرسال</dt>
                <dd class="mt-1 text-ink" dir="ltr">{{ $application->submitted_at->timezone('Asia/Riyadh')->format('Y-m-d H:i') }}</dd>
            </div>
        </dl>

        <ol class="mt-8 space-y-3">
            <li class="flex items-center gap-3"><span class="size-3 rounded-full bg-brand" aria-hidden="true"></span> أُرسل الطلب</li>
            <li class="flex items-center gap-3 {{ $attempt?->isFinished() ? '' : 'text-muted' }}">
                <span class="size-3 rounded-full {{ $attempt?->isFinished() ? 'bg-brand' : 'border border-gold' }}" aria-hidden="true"></span>
                اختبار الاجتياز {{ $attempt?->isFinished() && ! $application->selection ? '— أدّيتِه، والدرجة تظهر مع نتيجة الفرز' : '' }}
            </li>
            <li class="flex items-center gap-3 {{ $application->selection ? '' : 'text-muted' }}"><span class="size-3 rounded-full {{ $application->selection ? 'bg-brand' : 'border border-gold' }}" aria-hidden="true"></span> الفرز وإعلان النتائج</li>
        </ol>

        @if ($application->selection)
            @php($parts = $application->score_breakdown)
            <div class="mt-10 rounded-2xl border p-6 {{ $application->selection === \App\Models\Application::SELECTION_TRAINEE ? 'border-brand bg-mist' : 'border-line bg-white' }}">
                @if ($application->selection === \App\Models\Application::SELECTION_TRAINEE)
                    <h2 class="text-xl font-bold text-brand">قُبلتِ في البرنامج</h2>
                    <p class="mt-2 leading-relaxed">مبارك! أنتِ من متدربات الدفعة. الخطوة الأولى: القياس القبلي لمهارات البحث.</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('journey') }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand px-5 font-semibold text-white hover:bg-brand-2">رحلتي</a>
                        @if (! $application->cohort->post_measure_opened_at)
                            <a href="{{ route('measure.show', 'pre') }}" class="inline-flex min-h-11 items-center rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">القياس القبلي</a>
                        @else
                            <a href="{{ route('measure.show', 'post') }}" class="inline-flex min-h-11 items-center rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">القياس البعدي</a>
                        @endif
                    </div>
                @elseif ($application->selection === \App\Models\Application::SELECTION_WITHDRAWN)
                    <h2 class="text-xl font-bold">حالة المشاركة</h2>
                    <p class="mt-2 leading-relaxed">سُجّل انسحابكِ من البرنامج. نسأل الله لكِ التوفيق.</p>
                @else
                    <h2 class="text-xl font-bold">نتيجة الفرز</h2>
                    <p class="mt-2 leading-relaxed">نعتذر عن عدم قبولكِ في هذه الدفعة، ونشكر لكِ تقديمكِ.</p>
                @endif
                @if ($parts)
                    <dl class="mt-5 grid grid-cols-2 gap-3 text-sm sm:grid-cols-5">
                        <div><dt class="text-muted">الاختبار</dt><dd class="font-semibold" dir="ltr">{{ number_format($parts['test'], 2) }}</dd></div>
                        <div><dt class="text-muted">المؤهل</dt><dd class="font-semibold" dir="ltr">{{ $parts['qualification'] }}</dd></div>
                        <div><dt class="text-muted">الدورات</dt><dd class="font-semibold" dir="ltr">{{ $parts['courses'] }}</dd></div>
                        <div><dt class="text-muted">التقدير</dt><dd class="font-semibold" dir="ltr">{{ $parts['grade'] }}</dd></div>
                        <div><dt class="text-muted">المجموع من 100</dt><dd class="font-semibold text-brand" dir="ltr">{{ number_format($parts['total'], 2) }}</dd></div>
                    </dl>
                @endif
            </div>
        @endif

        @unless ($attempt?->isFinished())
            <div class="mt-10 rounded-2xl border border-gold/40 bg-gold-soft p-6">
                <h2 class="text-xl font-bold">كتاب الاختبار واختبار الاجتياز</h2>
                <p class="mt-2 leading-relaxed text-ink">أسئلة الاختبار من كتاب «مدارج البحث العلمي» الذي أعدّه فريق البرنامج: {{ config('madarij.test.question_count') }} عبارة صح وخطأ في {{ config('madarij.test.duration_minutes') }} دقيقة، ومحاولة واحدة. اقرئي الكتاب قبل أن تبدئي.</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    @if ($hasBook)
                        <a href="{{ route('test.book') }}" class="inline-flex min-h-11 items-center rounded-xl border border-brand bg-white px-5 font-medium text-brand hover:bg-cream">تحميل الكتاب (PDF)</a>
                    @else
                        <span class="inline-flex min-h-11 items-center text-sm text-muted">يُتاح الكتاب هنا قريباً.</span>
                    @endif

                    @if ($attempt)
                        <a href="{{ route('test.show') }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand px-5 font-semibold text-white hover:bg-brand-2">أكملي الاختبار</a>
                    @elseif ($testOpen)
                        <form method="POST" action="{{ route('test.start') }}">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 items-center rounded-xl bg-brand px-5 font-semibold text-white hover:bg-brand-2">ابدئي الاختبار</button>
                        </form>
                    @else
                        <span class="inline-flex min-h-11 items-center text-sm text-muted">انتهت مدة الاختبار.</span>
                    @endif
                </div>
            </div>
        @endunless

        <p class="mt-8 text-sm text-muted">لا يُعدَّل الطلب بعد إرساله. للاستفسار: <a href="mailto:{{ config('madarij.contact_email') }}" class="underline" dir="ltr">{{ config('madarij.contact_email') }}</a></p>
    </section>
@endsection
