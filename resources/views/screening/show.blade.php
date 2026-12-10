@extends('layouts.app')

@section('title', 'طلب '.$application->reference)

@section('content')
    @php($yes = fn ($v) => $v === true ? 'نعم' : ($v === false ? 'لا' : '—'))
    <section class="mx-auto max-w-3xl px-5 py-12">
        <a href="{{ route('screening.index') }}" class="text-sm text-brand underline">العودة إلى لوحة الفرز</a>
        <h1 class="mt-3 text-2xl font-bold">{{ $application->full_name }} <span class="text-base font-normal text-muted" dir="ltr">{{ $application->reference }}</span></h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        <dl class="mt-6 grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <div><dt class="text-sm text-muted">الفئة</dt><dd>{{ \App\Support\Screening\Screening::CATEGORIES[$category] ?? $category }}</dd></div>
            <div><dt class="text-sm text-muted">رقم الهوية</dt><dd dir="ltr">{{ $application->maskedNationalId() }}</dd></div>
            <div><dt class="text-sm text-muted">المؤهل</dt><dd>{{ \App\Models\Application::QUALIFICATIONS[$application->qualification] ?? '—' }}</dd></div>
            <div><dt class="text-sm text-muted">التقدير</dt><dd>{{ \App\Models\Application::GRADES[$application->grade] ?? '—' }}</dd></div>
            <div><dt class="text-sm text-muted">التخصص</dt><dd>{{ \App\Models\Application::SPECIALIZATIONS[$application->specialization] ?? '—' }}</dd></div>
            <div><dt class="text-sm text-muted">سبق كتابة بحث</dt><dd>{{ $yes($application->wrote_research) }}</dd></div>
            <div><dt class="text-sm text-muted">دورات سابقة في البحث</dt><dd>{{ $yes($application->prior_courses) }}</dd></div>
            <div><dt class="text-sm text-muted">موظفة في الرئاسة</dt><dd>{{ $yes($application->presidency_employee) }}</dd></div>
            <div><dt class="text-sm text-muted">المجال</dt><dd>{{ \App\Models\Application::FIELDS[$application->field] ?? '—' }}</dd></div>
            <div><dt class="text-sm text-muted">الاختبار</dt><dd dir="ltr">{{ $application->attempt?->isFinished() ? $application->attempt->score.' / '.count((array) $application->attempt->question_ids) : '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-sm text-muted">فكرة الموضوع</dt><dd class="leading-relaxed">{{ $application->topic_idea ?: '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-sm text-muted">خدمة احتياجات الرئاسة</dt><dd class="leading-relaxed">{{ $application->presidency_need ?: '—' }}</dd></div>
        </dl>

        <div class="mt-6 flex flex-wrap gap-3">
            @if ($application->qualification_file)
                <a href="{{ route('screening.file', [$application, 'qualification']) }}" class="inline-flex min-h-11 items-center rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">تنزيل المؤهل</a>
            @endif
            @if ($application->cv_file)
                <a href="{{ route('screening.file', [$application, 'cv']) }}" class="inline-flex min-h-11 items-center rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">تنزيل السيرة الذاتية</a>
            @endif
        </div>

        @if ($application->selection === \App\Models\Application::SELECTION_TRAINEE)
            <form method="POST" action="{{ route('screening.withdraw', $application) }}" class="mt-8 space-y-3 rounded-2xl border border-line bg-white p-6">
                @csrf
                <label for="wreason" class="block font-medium text-brand">تسجيل انسحاب المتدربة بسبب مكتوب</label>
                <p class="text-sm text-muted">قبل نهاية الدورة الثانية تحلّ محلها التالية في فئتها من قائمة الفرز.</p>
                <textarea id="wreason" name="reason" rows="2" required minlength="5" class="block w-full rounded-xl border border-line px-4 py-3"></textarea>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" required> أؤكد تسجيل الانسحاب</label>
                <button class="min-h-11 rounded-xl border border-red-700 px-5 font-medium text-red-700">تسجيل الانسحاب</button>
            </form>
        @elseif ($application->selection === \App\Models\Application::SELECTION_WITHDRAWN)
            <p class="mt-8 rounded-2xl border border-line bg-white p-5 text-red-700">منسحبة: {{ $application->withdrawal_reason }}</p>
        @endif

        @unless ($application->cohort->isScreeningApproved())
            @if ($application->isExcluded())
                <div class="mt-8 rounded-2xl border border-line bg-white p-6">
                    <p class="font-medium text-red-700">مستثنى من الفرز</p>
                    <p class="mt-2 leading-relaxed">{{ $application->exclusion_reason }}</p>
                    <form method="POST" action="{{ route('screening.restore', $application) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="min-h-11 rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">إعادة الطلب إلى الفرز</button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('screening.exclude', $application) }}" class="mt-8 space-y-3 rounded-2xl border border-line bg-white p-6">
                    @csrf
                    <label for="reason" class="block font-medium text-brand">استثناء الطلب من الفرز بسبب مكتوب</label>
                    <textarea id="reason" name="reason" rows="3" minlength="10" maxlength="500" required class="block w-full rounded-xl border border-line px-4 py-3">{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="min-h-11 rounded-xl border border-red-700 px-5 font-medium text-red-700">استثناء الطلب</button>
                </form>
            @endif
        @endunless
    </section>
@endsection
