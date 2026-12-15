@extends('layouts.app')

@section('title', 'الأسئلة الشائعة والدليل')

@section('content')
    <x-page-header title="الأسئلة الشائعة والدليل الإرشادي" subtitle="محتوى الأسئلة الشائعة وملف الدليل الإرشادي." width="max-w-4xl" />
    <section class="page-body mx-auto max-w-4xl px-5 py-10">
        <x-flash />

        <form method="POST" action="{{ route('admin.content.guide') }}" enctype="multipart/form-data" class="mt-6 space-y-3 panel">
            @csrf
            <h2 class="panel-title">الدليل الإرشادي</h2>
            <p class="text-sm text-muted">{{ $cohort?->guide_path ? 'الدليل مرفوع، ورفع ملف جديد يستبدله.' : 'لم يُرفع بعد.' }} PDF حتى 50 ميغابايت، ويُتاح للجميع من الصفحة الرئيسية.</p>
            <input type="file" name="guide" accept=".pdf" required class="block text-sm">
            @error('guide')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            <button class="btn btn-secondary">رفع الدليل</button>
        </form>

        <h2 class="mt-10 panel-title">الأسئلة الشائعة</h2>
        @if ($faqs->isEmpty())
            <p class="empty-state mt-3">تُعرض الآن الأسئلة المحسومة في الوثيقة. إضافة أول سؤال تنقلها إلى هنا لتعديلها.</p>
        @endif
        <ul class="mt-3 space-y-3">
            @foreach ($faqs as $faq)
                <li class="panel panel-sm">
                    <p class="font-medium">{{ $faq->question }}</p>
                    <p class="mt-1 text-sm leading-relaxed">{{ $faq->answer }}</p>
                    <form method="POST" action="{{ route('admin.content.faq.delete', $faq) }}" class="mt-2">@csrf<button class="text-sm text-red-700 underline">حذف</button></form>
                </li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('admin.content.faq') }}" class="mt-6 space-y-3 panel">
            @csrf
            <x-text-field name="question" label="السؤال" required />
            <label class="block font-medium text-brand">الجواب<textarea name="answer" rows="3" required class="field mt-2 font-normal">{{ old('answer') }}</textarea></label>
            <button class="btn btn-secondary">إضافة</button>
        </form>
    </section>
@endsection
