@extends('layouts.app')

@section('title', 'استمارة التقديم')

@section('content')
    @php($a = $application)
    <section class="mx-auto max-w-3xl px-5 py-12">
        <h1 class="text-2xl font-bold">استمارة التقديم</h1>
        <p class="mt-2 text-muted">تُحفظ إجاباتكِ تلقائياً مسودةً، ولا يُعدَّل الطلب بعد إرساله.</p>
        <p class="mt-1 text-sm text-gold" data-autosave-status aria-live="polite"></p>

        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif
        @if ($closedReason)
            <p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800" role="alert">{{ $closedReason }}</p>
        @endif
        @error('action')
            <p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800" role="alert">{{ $message }}</p>
        @enderror
        @if ($errors->any())
            <p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800" role="alert">راجعي الحقول المشار إليها.</p>
        @endif

        <form method="POST" action="{{ route('apply.save') }}" enctype="multipart/form-data" class="mt-8 space-y-10" data-autosave="{{ route('apply.autosave') }}" novalidate>
            @csrf

            <fieldset class="space-y-5 rounded-2xl border border-line bg-white p-6">
                <legend class="px-2 font-display text-lg font-semibold text-brand">١. البيانات الشخصية</legend>
                <x-text-field name="national_id" label="رقم الهوية الوطنية" :ltr="true" inputmode="numeric" maxlength="10" autocomplete="off"
                    :hint="$a->national_id ? 'محفوظ: '.$a->maskedNationalId().' — اكتبيه من جديد فقط إن أردتِ تغييره' : 'عشرة أرقام يبدأ بالرقم 1'" />
                <x-text-field name="full_name" label="الاسم الرباعي" :value="$a->full_name" autocomplete="name" />
                <x-text-field name="age" label="العمر" type="number" :value="$a->age" min="15" max="99" inputmode="numeric" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-text-field name="mobile" label="رقم الجوال" :value="$a->mobile" :ltr="true" inputmode="tel" maxlength="10" autocomplete="tel" />
                    <x-text-field name="mobile_alt" label="رقم جوال آخر" :value="$a->mobile_alt" :ltr="true" inputmode="tel" maxlength="10" />
                </div>
                <div>
                    <p class="font-medium text-brand">البريد الإلكتروني</p>
                    <p class="mt-2 text-ink" dir="ltr">{{ $email }}</p>
                </div>
            </fieldset>

            <fieldset class="space-y-5 rounded-2xl border border-line bg-white p-6">
                <legend class="px-2 font-display text-lg font-semibold text-brand">٢. المؤهل العلمي</legend>
                <x-radio-group name="qualification" label="أعلى مؤهل علمي" :options="\App\Models\Application::QUALIFICATIONS" :value="$a->qualification" />
                <x-radio-group name="wrote_research" label="هل سبق أن كتبتِ بحثاً علمياً؟" :options="['1' => 'نعم', '0' => 'لا']" :value="$a->wrote_research" show-when="qualification=bachelor" hint="لحملة البكالوريوس فقط" />
                <x-radio-group name="grade" label="التقدير" :options="\App\Models\Application::GRADES" :value="$a->grade" />
                <x-radio-group name="specialization" label="التخصص" :options="\App\Models\Application::SPECIALIZATIONS" :value="$a->specialization" hint="التخصص الآخر يُقبل لموظفات رئاسة الشؤون الدينية فقط" />
                <div>
                    <label for="qualification_file" class="block font-medium text-brand">إرفاق آخر مؤهل</label>
                    <p class="mt-1 text-sm text-muted">PDF أو صورة، حتى 5 ميغابايت. @if ($a->qualification_file) <span class="text-brand">مرفق محفوظ.</span> @endif</p>
                    <input id="qualification_file" name="qualification_file" type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-2 block w-full text-sm">
                    @error('qualification_file')
                        <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </fieldset>

            <fieldset class="space-y-5 rounded-2xl border border-line bg-white p-6">
                <legend class="px-2 font-display text-lg font-semibold text-brand">٣. الخبرة والوظيفة</legend>
                <x-radio-group name="prior_courses" label="هل حضرتِ دورات سابقة في البحث العلمي؟" :options="['1' => 'نعم', '0' => 'لا']" :value="$a->prior_courses" />
                <div>
                    <label for="cv_file" class="block font-medium text-brand">إرفاق السيرة الذاتية</label>
                    <p class="mt-1 text-sm text-muted">PDF، حتى 5 ميغابايت. @if ($a->cv_file) <span class="text-brand">مرفق محفوظ.</span> @endif</p>
                    <input id="cv_file" name="cv_file" type="file" accept=".pdf" class="mt-2 block w-full text-sm">
                    @error('cv_file')
                        <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <x-radio-group name="employment" label="الوظيفة" :options="\App\Models\Application::EMPLOYMENT" :value="$a->employment" />
                <x-radio-group name="presidency_employee" label="هل أنتِ موظفة في رئاسة الشؤون الدينية؟" :options="['1' => 'نعم', '0' => 'لا']" :value="$a->presidency_employee" show-when="employment=employed" />
            </fieldset>

            <fieldset class="space-y-5 rounded-2xl border border-line bg-white p-6">
                <legend class="px-2 font-display text-lg font-semibold text-brand">٤. الاهتمام البحثي</legend>
                <x-radio-group name="field" label="المجال المقترح" :options="\App\Models\Application::FIELDS" :value="$a->field" />
                <div>
                    <label for="topic_idea" class="block font-medium text-brand">فكرة موضوع مبدئية (اختيارية)</label>
                    <textarea id="topic_idea" name="topic_idea" rows="3" data-word-limit="50" class="mt-2 block w-full rounded-xl border border-line bg-white p-4 focus:border-brand">{{ old('topic_idea', $a->topic_idea) }}</textarea>
                    <p class="mt-1 text-sm text-muted" data-word-count-for="topic_idea">خمسون كلمة على الأكثر</p>
                    @error('topic_idea')
                        <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="presidency_need" class="block font-medium text-brand">كيف يخدم موضوعكِ احتياجات الرئاسة؟ (اختياري)</label>
                    <textarea id="presidency_need" name="presidency_need" rows="4" data-word-limit="100" class="mt-2 block w-full rounded-xl border border-line bg-white p-4 focus:border-brand">{{ old('presidency_need', $a->presidency_need) }}</textarea>
                    <p class="mt-1 text-sm text-muted" data-word-count-for="presidency_need">مئة كلمة على الأكثر</p>
                    @error('presidency_need')
                        <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
            </fieldset>

            <fieldset class="space-y-3 rounded-2xl border border-line bg-white p-6">
                <legend class="px-2 font-display text-lg font-semibold text-brand">٥. التعهدات</legend>
                @foreach ([
                    'pledge_attendance' => 'أتعهد بحضور ما لا يقل عن 90% من اللقاءات عن بُعد.',
                    'pledge_commitment' => 'أتعهد بالتفرغ اللازم وتسليم التكليفات في مواعيدها.',
                    'pledge_conduct' => 'أتعهد بحسن السيرة، وأقر بصحة البيانات المدخلة.',
                    'pledge_data' => 'أوافق على استخدام بياناتي لأغراض البرنامج وحدها.',
                ] as $pledge => $text)
                    <label class="flex min-h-11 cursor-pointer items-start gap-3">
                        <input type="hidden" name="{{ $pledge }}" value="0">
                        <input type="checkbox" name="{{ $pledge }}" value="1" @checked(old($pledge, $a->{$pledge})) class="mt-1 size-5 accent-brand">
                        <span class="leading-relaxed">{{ $text }}</span>
                    </label>
                    @error($pledge)
                        <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                @endforeach
                <p class="text-sm text-muted">تفاصيل استخدام البيانات وحمايتها في <a href="{{ route('privacy') }}" target="_blank" class="underline">الخصوصية وشروط الاستخدام</a>.</p>
            </fieldset>

            <div class="flex flex-wrap gap-3">
                <button type="submit" name="action" value="save" class="inline-flex min-h-12 items-center rounded-xl border border-brand px-6 font-medium text-brand hover:bg-cream">حفظ المسودة</button>
                <button type="submit" name="action" value="submit" class="inline-flex min-h-12 items-center rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">إرسال الطلب نهائياً</button>
            </div>
            <p class="text-sm text-muted">بعد الإرسال لا يمكن تعديل الطلب.</p>
        </form>
    </section>
@endsection
