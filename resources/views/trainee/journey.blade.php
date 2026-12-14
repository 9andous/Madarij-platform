@extends('layouts.app')

@section('title', 'رحلتي')

@section('content')
    @php($tz = 'Asia/Riyadh')
    <section class="mx-auto max-w-4xl px-5 py-12">
        <h1 class="text-2xl font-bold">رحلتي</h1>
        <p class="mt-1 text-muted">{{ $application->full_name }} · <span dir="ltr">{{ $application->reference }}</span></p>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        <ol class="mt-6 grid gap-2 sm:grid-cols-5">
            @foreach (config('madarij.stages') as $i => $stage)
                <li class="rounded-xl border border-line bg-white p-3 text-sm"><span class="font-semibold text-brand">{{ $i + 1 }}.</span> {{ $stage['title'] }}</li>
            @endforeach
        </ol>

        @foreach ($open as $meeting)
            <a href="{{ route('attend.form', $meeting) }}" class="mt-6 flex min-h-12 items-center justify-center rounded-xl bg-brand px-6 font-semibold text-white hover:bg-brand-2">تسجيل الحضور والتقييم: {{ $meeting->course->title }}</a>
        @endforeach

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-sm text-muted">نسبة الحضور (الحد {{ config('madarij.attendance.threshold') }}%)</p>
                <p class="mt-1 font-display text-3xl font-bold {{ $rate['state'] === 'below' ? 'text-red-700' : 'text-brand' }}" dir="ltr">{{ $rate['percent'] === null ? '—' : number_format($rate['percent'], 2).'%' }}</p>
                <p class="text-sm text-muted">{{ $rate['attended'] }} من {{ $rate['held'] }} لقاء منعقد</p>
                @if ($rate['state'] === 'warning')
                    <p class="mt-2 text-sm text-red-700">غياب واحد آخر ينزل بكِ عن الحد.</p>
                @elseif ($rate['state'] === 'below')
                    <p class="mt-2 text-sm text-red-700">نزلتِ عن حد الحضور.</p>
                @endif
            </div>
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-sm text-muted">اللقاء القادم</p>
                @if ($next)
                    <p class="mt-1 font-medium">{{ $next->course->title }}</p>
                    <p class="text-sm" dir="ltr">{{ $next->starts_at->timezone($tz)->format('Y-m-d H:i') }}</p>
                    @if ($next->zoomVisible())
                        <a href="{{ $next->zoom_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex min-h-11 items-center rounded-xl border border-brand px-4 text-brand">دخول اللقاء على زوم</a>
                    @else
                        <p class="mt-2 text-xs text-muted">يظهر رابط زوم قبل اللقاء بربع ساعة.</p>
                    @endif
                @else
                    <p class="mt-1 text-sm">لا لقاءات قادمة.</p>
                @endif
            </div>
            <div class="rounded-2xl border border-line bg-white p-5">
                <p class="text-sm text-muted">القياس القبلي والبعدي</p>
                <p class="mt-1">القبلي: {{ $measures->get('pre')?->isSubmitted() ? 'مكتمل' : 'لم يكتمل' }}</p>
                @unless ($cohort->post_measure_opened_at || $measures->get('pre')?->isSubmitted())
                    <a href="{{ route('measure.show', 'pre') }}" class="text-sm text-brand underline">أكملي القياس القبلي</a>
                @endunless
                @if ($cohort->post_measure_opened_at)
                    <p class="mt-1">البعدي: {{ $measures->get('post')?->isSubmitted() ? 'مكتمل' : 'لم يكتمل' }}</p>
                    @unless ($measures->get('post')?->isSubmitted())
                        <a href="{{ route('measure.show', 'post') }}" class="text-sm text-brand underline">أكملي القياس البعدي</a>
                    @endunless
                @endif
            </div>
        </div>

        <a href="{{ route('research') }}" class="mt-6 flex min-h-12 items-center justify-center rounded-xl border border-brand px-6 font-semibold text-brand hover:bg-cream">بحثي</a>
        @if (\App\Http\Controllers\Trainee\JourneyController::programCertificateEarned($cohort, auth()->id()))
            <a href="{{ route('certificates.program') }}" class="mt-3 flex min-h-12 items-center justify-center rounded-xl border border-brand bg-mist px-6 font-semibold text-brand">شهادة البرنامج</a>
        @endif
        @if (\App\Http\Controllers\Trainee\JourneyController::courseCertificateEarned($rate))
            <a href="{{ route('certificates.courses') }}" class="mt-6 flex min-h-12 items-center justify-center rounded-xl border border-brand bg-mist px-6 font-semibold text-brand">شهادة إتمام الدورات</a>
        @endif

        <h2 class="mt-10 text-lg font-bold">التكليفات والخطة البحثية</h2>
        <ul class="mt-3 space-y-3">
            @forelse ($assignments as $assignment)
                @php($mine = $submissions->get($assignment->id))
                <li class="rounded-2xl border border-line bg-white p-5">
                    <div class="flex flex-wrap justify-between gap-2">
                        <p class="font-medium">{{ \App\Models\Assignment::KINDS[$assignment->kind] }}: {{ $assignment->title }}</p>
                        <p class="text-sm text-muted">آخر موعد <span dir="ltr">{{ $assignment->due_at->timezone($tz)->format('Y-m-d H:i') }}</span></p>
                    </div>
                    @if ($assignment->description)
                        <p class="mt-2 text-sm leading-relaxed">{{ $assignment->description }}</p>
                    @endif
                    <p class="mt-2 text-sm {{ $mine ? 'text-brand' : 'text-muted' }}">{{ $mine ? 'استُلم'.($mine->is_late ? ' (متأخر)' : '') : 'لم تُرسلي بعد' }}</p>
                    <form method="POST" action="{{ route('submissions.store', $assignment) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="file" name="file" accept=".pdf,.doc,.docx" required class="text-sm">
                        <button type="submit" class="min-h-11 rounded-xl border border-brand px-4 text-sm text-brand">{{ $mine ? 'استبدال الملف' : 'رفع الملف' }}</button>
                    </form>
                    @error('file')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </li>
            @empty
                <li class="text-sm text-muted">لا تكليفات بعد.</li>
            @endforelse
        </ul>

        <h2 class="mt-10 text-lg font-bold">الدورات</h2>
        <ul class="mt-3 space-y-3">
            @foreach ($courses as $course)
                <li class="rounded-2xl border border-line bg-white p-5">
                    <div class="flex flex-wrap justify-between gap-2">
                        <p class="font-medium">{{ $course->position }}. {{ $course->title }}</p>
                        <p class="text-sm text-muted">{{ $course->trainer }}</p>
                    </div>
                    <ul class="mt-2 text-sm">
                        @foreach ($course->meetings as $meeting)
                            <li class="flex justify-between"><span dir="ltr">{{ $meeting->starts_at->timezone($tz)->format('Y-m-d H:i') }}</span><span class="text-muted">{{ in_array($meeting->id, $attended, true) ? 'حضرتِ' : ($meeting->isHeld() ? 'غياب' : 'قادم') }}</span></li>
                        @endforeach
                    </ul>
                    @if ($course->kit_visible && $course->kit_path)
                        <a href="{{ route('journey.kit', $course) }}" class="mt-3 inline-flex text-sm text-brand underline">تنزيل الحقيبة التدريبية</a>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endsection
