@extends('layouts.app')

@section('title', $course->title)

@section('content')
    @php($fmt = fn ($v) => $v === null ? '—' : number_format($v, 2))
    <x-page-header :title="$course->title" :subtitle="$course->trainer" :back="[route('admin.courses'), 'الدورات واللقاءات']" width="max-w-5xl" />
    <section class="page-body mx-auto max-w-5xl px-5 py-10">
        <x-flash />

        <form method="POST" action="{{ route('admin.courses.trainer', $course) }}" class="mt-6 flex flex-wrap items-end gap-3 panel">
            @csrf
            <x-text-field name="trainer" label="المدرب" :value="$course->trainer" />
            <x-text-field name="trainer_email" label="بريد المدرب" type="email" :ltr="true" :value="$course->trainer_email" />
            <button class="btn btn-secondary">حفظ</button>
        </form>
        @if ($course->trainer_email)
            <form method="POST" action="{{ route('admin.courses.send-report', $course) }}" class="mt-3 flex flex-wrap items-center gap-3">
                @csrf
                <button class="btn btn-primary btn-sm">إرسال تقرير الدورة للمدرب</button>
                <span class="text-sm text-muted">يصله عدد اللقاءات والحضور ومتوسط كل سؤال تقييم، بلا أسماء ولا ملاحظات.@if ($course->report_sent_at) أُرسل آخر مرة <span dir="ltr">{{ $course->report_sent_at->timezone($tz)->format('Y-m-d H:i') }}</span>.@endif</span>
            </form>
        @endif

        <h2 class="mt-8 panel-title">اللقاءات</h2>
        <ul class="mt-3 space-y-3">
            @forelse ($course->meetings as $meeting)
                <li class="panel">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p dir="ltr" class="text-sm">{{ $meeting->starts_at->timezone($tz)->format('Y-m-d H:i') }} – {{ $meeting->ends_at->timezone($tz)->format('H:i') }}</p>
                        <p class="text-sm">{{ $meeting->attendances()->count() }} سجّلن · {{ $meeting->attendanceOpen() ? 'التسجيل مفتوح' : ($meeting->closed_at ? 'أُغلق التسجيل' : 'التسجيل غير مفتوح الآن') }}</p>
                    </div>
                    <p class="mt-3 text-sm text-muted">رمز اللقاء</p>
                    <p class="font-display text-4xl font-bold tracking-[0.3em] text-brand" dir="ltr">{{ $meeting->code }}</p>
                    <p class="mt-2 break-all text-xs text-muted" dir="ltr">{{ route('attend.form', $meeting) }}</p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('admin.meetings.code', $meeting) }}">@csrf<button class="btn btn-secondary btn-sm">رمز جديد</button></form>
                        @unless ($meeting->closed_at)
                            <form method="POST" action="{{ route('admin.meetings.close', $meeting) }}">@csrf<button class="btn btn-danger btn-sm">إغلاق التسجيل</button></form>
                        @endunless
                    </div>
                </li>
            @empty
                <li class="empty-state">لا لقاءات بعد.</li>
            @endforelse
        </ul>

        <form method="POST" action="{{ route('admin.courses.meetings', $course) }}" class="mt-6 grid gap-5 panel sm:grid-cols-3">
            @csrf
            <h3 class="panel-title sm:col-span-3">إضافة لقاء <span class="text-sm font-normal text-muted">(بتوقيت الرياض)</span></h3>
            <x-text-field name="starts_at" label="البداية" type="datetime-local" :ltr="true" required />
            <x-text-field name="ends_at" label="النهاية" type="datetime-local" :ltr="true" required />
            <x-text-field name="zoom_url" label="رابط زوم" type="url" :ltr="true" />
            <div class="sm:col-span-3"><button class="btn btn-secondary">إضافة اللقاء</button></div>
        </form>

        <form method="POST" action="{{ route('admin.courses.kit', $course) }}" enctype="multipart/form-data" class="mt-6 space-y-4 panel">
            @csrf
            <h3 class="panel-title">الحقيبة التدريبية</h3>
            <p class="text-sm text-muted">{{ $course->kit_path ? 'الحقيبة مرفوعة.' : 'لم تُرفع بعد.' }} PDF أو عرض تقديمي حتى 50 ميغابايت، ويظهر للمتدربات المقبولات فقط.</p>
            <input name="kit" type="file" accept=".pdf,.ppt,.pptx" class="block w-full text-sm">
            <input type="hidden" name="kit_visible" value="0">
            <label class="flex items-center gap-2"><input type="checkbox" name="kit_visible" value="1" @checked($course->kit_visible)> إظهارها للمتدربات في صفحة الدورة</label>
            @error('kit')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            <button class="btn btn-secondary">حفظ</button>
        </form>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-3">
            <h2 class="panel-title">التقييم ({{ $attendees }} حاضرة)</h2>
            <a href="{{ route('admin.courses.report', $course) }}" class="text-sm text-brand underline">تقرير المدرب للطباعة أو الحفظ PDF</a>
        </div>
        <div class="mt-3 table-wrap">
            <table class="data-table">
                <thead><tr><th>السؤال</th><th>عن</th><th>المتوسط من 5</th><th>الإجابات</th></tr></thead>
                <tbody>
                    @foreach ($averages as $row)
                        <tr><td>{{ $row['text'] }}</td><td>{{ $row['about'] === 'course' ? 'الدورة' : 'المدرب' }}</td><td dir="ltr">{{ $fmt($row['avg']) }}</td><td dir="ltr">{{ $row['count'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 class="mt-10 panel-title">حضور المتدربات</h2>
        <ul class="mt-3 list-panel text-sm">
            @forelse ($rates as $r)
                <li class="flex justify-between px-4 py-2"><span>{{ $r['name'] }}</span><span class="{{ $r['rate']['state'] === 'below' ? 'text-red-700' : ($r['rate']['state'] === 'warning' ? 'text-gold' : 'text-muted') }}" dir="ltr">{{ $r['rate']['percent'] === null ? '—' : number_format($r['rate']['percent'], 2).'%' }}</span></li>
            @empty
                <li class="px-4 py-2 text-muted">لا متدربات بعد.</li>
            @endforelse
        </ul>
    </section>
@endsection
