@extends('layouts.app')

@section('title', 'إعدادات الدفعة')

@section('content')
    @php($fmt = fn ($date) => $date?->timezone($tz)->format('Y-m-d\TH:i'))
    <section class="mx-auto max-w-3xl px-5 py-12">
        <h1 class="text-2xl font-bold">إعدادات الدفعة والاختبار</h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        @if ($cohort)
            <dl class="mt-6 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">طلبات مرسلة</dt><dd class="font-display text-2xl font-bold text-brand">{{ number_format($submitted) }}</dd></div>
                <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">مسودات</dt><dd class="font-display text-2xl font-bold text-brand">{{ number_format($drafts) }}</dd></div>
                <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">عبارات الاختبار</dt><dd class="font-display text-2xl font-bold text-brand">{{ number_format($questions) }}</dd></div>
            </dl>
        @endif

        <form method="POST" action="{{ route('admin.cohort.save') }}" class="mt-8 space-y-5 rounded-2xl border border-line bg-white p-6">
            @csrf
            <h2 class="text-lg font-bold">الدفعة ونافذة التقديم <span class="text-sm font-normal text-muted">(بتوقيت الرياض)</span></h2>
            @if ($locked)
                <p class="rounded-xl bg-gold-soft px-4 py-3 text-sm text-ink">فُتح التقديم، فقُفل موعد الفتح وسقف الطلبات.</p>
            @endif
            <x-text-field name="name" label="اسم الدفعة" :value="$cohort?->name" required />
            <x-text-field name="hijri_year" label="السنة الهجرية" :value="$cohort?->hijri_year ?? '1448'" :ltr="true" inputmode="numeric" maxlength="4" required />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-text-field name="application_opens_at" label="فتح التقديم" type="datetime-local" :value="$fmt($cohort?->application_opens_at)" :ltr="true" :disabled="$locked" />
                <x-text-field name="application_closes_at" label="إغلاق التقديم" type="datetime-local" :value="$fmt($cohort?->application_closes_at)" :ltr="true" required />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-text-field name="application_cap" label="سقف الطلبات المرسلة" type="number" :value="$cohort?->application_cap ?? config('madarij.application.cap')" min="1" max="5000" :disabled="$locked" />
                <x-text-field name="test_closes_at" label="إغلاق الاختبار (اختياري)" type="datetime-local" :value="$fmt($cohort?->test_closes_at)" :ltr="true" />
            </div>
            <button type="submit" class="min-h-12 rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">حفظ الإعدادات</button>
        </form>

        @if ($cohort)
            @php($suggested = \App\Support\Screening\Screening::proportionalQuotas((int) $screening['trainees'], config('madarij.screening.quotas')))
            <form method="POST" action="{{ route('admin.cohort.screening') }}" class="mt-8 space-y-5 rounded-2xl border border-line bg-white p-6">
                @csrf
                <h2 class="text-lg font-bold">الفرز: الأعداد والحصص وحد الاجتياز</h2>
                <p class="text-sm leading-relaxed text-muted">الدرجة من مئة: الاختبار 40، والمؤهل (دكتوراه 30، ماجستير 20، بكالوريوس 10)، والدورات 15، والتقدير (ممتاز 15، جيد جداً مرتفع 10). مجموع الحصص يساوي عدد المتدربات، وتُقفل هذه الإعدادات بعد فتح التقديم.</p>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-text-field name="trainees" label="عدد المتدربات" type="number" :value="$screening['trainees']" min="1" max="1000" :disabled="$locked" />
                    <x-text-field name="pass_mark" label="حد الاجتياز (من {{ config('madarij.test.question_count') }})" type="number" :value="$screening['pass_mark']" min="0" :disabled="$locked" />
                </div>
                <div class="grid gap-5 sm:grid-cols-4">
                    @foreach (\App\Support\Screening\Screening::CATEGORIES as $key => $label)
                        <x-text-field name="quotas[{{ $key }}]" :label="$label" type="number" :value="$screening['quotas'][$key] ?? 0" min="0" :disabled="$locked" />
                    @endforeach
                </div>
                <p class="text-sm text-muted">التوزيع المتناسب لعدد {{ $screening['trainees'] }} مع بقاء حصة موظفات الرئاسة: ماجستير {{ $suggested['masters'] }}، بكالوريوس {{ $suggested['bachelor'] }}، دكتوراه {{ $suggested['phd'] }}.</p>
                @error('quotas')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                @error('trainees')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                @unless ($locked)
                    <button type="submit" class="min-h-11 rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">حفظ إعدادات الفرز</button>
                @endunless
            </form>

            <form method="POST" action="{{ route('admin.cohort.book') }}" enctype="multipart/form-data" class="mt-8 space-y-4 rounded-2xl border border-line bg-white p-6">
                @csrf
                <h2 class="text-lg font-bold">كتاب الاختبار</h2>
                <p class="text-sm text-muted">{{ $cohort->test_book_path ? 'الكتاب مرفوع. رفع ملف جديد يستبدله.' : 'لم يُرفع الكتاب بعد.' }} PDF حتى 50 ميغابايت، ويُتاح للمتقدمات المرسلات فقط.</p>
                <input name="book" type="file" accept=".pdf" required class="block w-full text-sm">
                @error('book')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <button type="submit" class="min-h-11 rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">رفع الكتاب</button>
            </form>

            <form method="POST" action="{{ route('admin.cohort.questions') }}" enctype="multipart/form-data" class="mt-8 space-y-4 rounded-2xl border border-line bg-white p-6">
                @csrf
                <h2 class="text-lg font-bold">بنك أسئلة الاختبار</h2>
                <p class="text-sm leading-relaxed text-muted">ملف CSV بعمودين: العبارة، ثم الإجابة (صح أو خطأ). الرفع يستبدل البنك كله، ويُمنع بعد أن تبدأ أي متقدمة الاختبار. الحد الأدنى {{ config('madarij.test.question_count') }} عبارة.</p>
                <input name="questions" type="file" accept=".csv,text/csv" required class="block w-full text-sm">
                @error('questions')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
                <button type="submit" class="min-h-11 rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">رفع البنك</button>
            </form>
        @endif
    </section>
@endsection
