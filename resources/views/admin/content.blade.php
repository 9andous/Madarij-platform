@extends('layouts.app')

@section('title', 'الأسئلة الشائعة والدليل')

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-12">
        <h1 class="text-2xl font-bold">الأسئلة الشائعة والدليل الإرشادي</h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('admin.content.guide') }}" enctype="multipart/form-data" class="mt-6 space-y-3 rounded-2xl border border-line bg-white p-6">
            @csrf
            <h2 class="font-bold">الدليل الإرشادي</h2>
            <p class="text-sm text-muted">{{ $cohort?->guide_path ? 'الدليل مرفوع، ورفع ملف جديد يستبدله.' : 'لم يُرفع بعد.' }} PDF حتى 50 ميغابايت، ويُتاح للجميع من الصفحة الرئيسية.</p>
            <input type="file" name="guide" accept=".pdf" required class="block text-sm">
            @error('guide')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            <button class="min-h-11 rounded-xl border border-brand px-5 text-brand">رفع الدليل</button>
        </form>

        <h2 class="mt-10 font-bold">الأسئلة الشائعة</h2>
        @if ($faqs->isEmpty())
            <p class="mt-2 text-sm text-muted">تُعرض الآن الأسئلة المحسومة في الوثيقة. إضافة أول سؤال تنقلها إلى هنا لتعديلها.</p>
        @endif
        <ul class="mt-3 space-y-3">
            @foreach ($faqs as $faq)
                <li class="rounded-2xl border border-line bg-white p-4">
                    <p class="font-medium">{{ $faq->question }}</p>
                    <p class="mt-1 text-sm leading-relaxed">{{ $faq->answer }}</p>
                    <form method="POST" action="{{ route('admin.content.faq.delete', $faq) }}" class="mt-2">@csrf<button class="text-sm text-red-700 underline">حذف</button></form>
                </li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('admin.content.faq') }}" class="mt-6 space-y-3 rounded-2xl border border-line bg-white p-6">
            @csrf
            <x-text-field name="question" label="السؤال" required />
            <label class="block font-medium text-brand">الجواب<textarea name="answer" rows="3" required class="mt-2 block w-full rounded-xl border border-line px-4 py-3 font-normal text-ink">{{ old('answer') }}</textarea></label>
            <button class="min-h-11 rounded-xl border border-brand px-5 text-brand">إضافة</button>
        </form>
    </section>
@endsection
