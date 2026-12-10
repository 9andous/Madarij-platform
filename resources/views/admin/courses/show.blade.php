@extends('layouts.app')

@section('title', $course->title)

@section('content')
    @php($fmt = fn ($v) => $v === null ? '—' : number_format($v, 2))
    <section class="mx-auto max-w-5xl px-5 py-12">
        <a href="{{ route('admin.courses') }}" class="text-sm text-brand underline">كل الدورات</a>
        <h1 class="mt-3 text-2xl font-bold">{{ $course->title }}</h1>
        <p class="text-muted">{{ $course->trainer }}</p>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.courses.trainer', $course) }}" class="mt-6 flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-5">
            @csrf
            <x-text-field name="trainer" label="المدرب" :value="$course->trainer" />
            <x-text-field name="trainer_email" label="بريد المدرب" type="email" :ltr="true" :value="$course->trainer_email" />
            <button class="min-h-12 rounded-xl border border-brand px-5 text-brand">حفظ</button>
        </form>
        @if ($course->trainer_email)
            <form method="POST" action="{{ route('admin.courses.send-report', $course) }}" class="mt-3 flex flex-wrap items-center gap-3">
                @csrf
                <button class="min-h-11 rounded-xl bg-brand px-5 text-sm text-white">إرسال تقرير الدورة للمدرب</button>
                <span class="text-sm text-muted">يصله عدد اللقاءات والحضور ومتوسط كل سؤال تقييم، بلا أسماء ولا ملاحظات.@if ($course->report_sent_at) أُرسل آخر مرة <span dir="ltr">{{ $course->report_sent_at->timezone($tz)->format('Y-m-d H:i') }}</span>.@endif</span>
            </form>
        @endif

        <h2 class="mt-8 text-lg font-bold">اللقاءات</h2>
        <ul class="mt-3 space-y-3">
            @forelse ($course->meetings as $meeting)
                <li class="rounded-2xl border border-line bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p dir="ltr" class="text-sm">{{ $meeting->starts_at->timezone($tz)->format('Y-m-d H:i') }} – {{ $meeting->ends_at->timezone($tz)->format('H:i') }}</p>
                        <p class="text-sm">{{ $meeting->attendances()->count() }} سجّلن · {{ $meeting->attendanceOpen() ? 'التسجيل مفتوح' : ($meeting->closed_at ? 'أُغلق التسجيل' : 'التسجيل غير مفتوح الآن') }}</p>
                    </div>
                    <p class="mt-3 text-sm text-muted">رمز اللقاء</p>
                    <p class="font-display text-4xl font-bold tracking-[0.3em] text-brand" dir="ltr">{{ $meeting->code }}</p>
                    <p class="mt-2 break-all text-xs text-muted" dir="ltr">{{ route('attend.form', $meeting) }}</p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('admin.meetings.code', $meeting) }}">@csrf<button class="min-h-11 rounded-xl border border-brand px-4 text-sm text-brand">رمز جديد</button></form>
                        @unless ($meeting->closed_at)
                            <form method="POST" action="{{ route('admin.meetings.close', $meeting) }}">@csrf<button class="min-h-11 rounded-xl border border-red-700 px-4 text-sm text-red-700">إغلاق التسجيل</button></form>
                        @endunless
                    </div>
                </li>
            @empty
                <li class="text-sm text-muted">لا لقاءات بعد.</li>
            @endforelse
        </ul>

        <form method="POST" action="{{ route('admin.courses.meetings', $course) }}" class="mt-6 grid gap-5 rounded-2xl border border-line bg-white p-6 sm:grid-cols-3">
            @csrf
            <h3 class="font-bold sm:col-span-3">إضافة لقاء <span class="text-sm font-normal text-muted">(بتوقيت الرياض)</span></h3>
            <x-text-field name="starts_at" label="البداية" type="datetime-local" :ltr="true" required />
            <x-text-field name="ends_at" label="النهاية" type="datetime-local" :ltr="true" required />
            <x-text-field name="zoom_url" label="رابط زوم" type="url" :ltr="true" />
            <div class="sm:col-span-3"><button class="min-h-11 rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">إضافة اللقاء</button></div>
        </form>

        <form method="POST" action="{{ route('admin.courses.kit', $course) }}" enctype="multipart/form-data" class="mt-6 space-y-4 rounded-2xl border border-line bg-white p-6">
            @csrf
            <h3 class="font-bold">الحقيبة التدريبية</h3>
            <p class="text-sm text-muted">{{ $course->kit_path ? 'الحقيبة مرفوعة.' : 'لم تُرفع بعد.' }} PDF أو عرض تقديمي حتى 50 ميغابايت، ويظهر للمتدربات المقبولات فقط.</p>
            <input name="kit" type="file" accept=".pdf,.ppt,.pptx" class="block w-full text-sm">
            <input type="hidden" name="kit_visible" value="0">
            <label class="flex items-center gap-2"><input type="checkbox" name="kit_visible" value="1" @checked($course->kit_visible)> إظهارها للمتدربات في صفحة الدورة</label>
            @error('kit')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            <button class="min-h-11 rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">حفظ</button>
        </form>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold">التقييم ({{ $attendees }} حاضرة)</h2>
            <a href="{{ route('admin.courses.report', $course) }}" class="text-sm text-brand underline">تقرير المدرب للطباعة أو الحفظ PDF</a>
        </div>
        <div class="mt-3 overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-sm">
                <thead class="bg-mist text-right"><tr><th class="px-3 py-3">السؤال</th><th class="px-3 py-3">عن</th><th class="px-3 py-3">المتوسط من 5</th><th class="px-3 py-3">الإجابات</th></tr></thead>
                <tbody>
                    @foreach ($averages as $row)
                        <tr class="border-t border-line"><td class="px-3 py-2">{{ $row['text'] }}</td><td class="px-3 py-2">{{ $row['about'] === 'course' ? 'الدورة' : 'المدرب' }}</td><td class="px-3 py-2" dir="ltr">{{ $fmt($row['avg']) }}</td><td class="px-3 py-2" dir="ltr">{{ $row['count'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h2 class="mt-10 text-lg font-bold">حضور المتدربات</h2>
        <ul class="mt-3 divide-y divide-line rounded-2xl border border-line bg-white text-sm">
            @forelse ($rates as $r)
                <li class="flex justify-between px-4 py-2"><span>{{ $r['name'] }}</span><span class="{{ $r['rate']['state'] === 'below' ? 'text-red-700' : ($r['rate']['state'] === 'warning' ? 'text-gold' : 'text-muted') }}" dir="ltr">{{ $r['rate']['percent'] === null ? '—' : number_format($r['rate']['percent'], 2).'%' }}</span></li>
            @empty
                <li class="px-4 py-2 text-muted">لا متدربات بعد.</li>
            @endforelse
        </ul>
    </section>
@endsection
