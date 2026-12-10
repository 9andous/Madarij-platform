@extends('layouts.app')

@section('title', 'الدورات واللقاءات')

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12">
        <h1 class="text-2xl font-bold">الدورات واللقاءات</h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        @if ($courses->isEmpty())
            <form method="POST" action="{{ route('admin.courses.seed') }}" class="mt-6">
                @csrf
                <button type="submit" class="min-h-12 rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">إضافة الدورات الثماني المعتمدة</button>
            </form>
        @endif

        <ul class="mt-6 space-y-3">
            @foreach ($courses as $course)
                <li><a href="{{ route('admin.courses.show', $course) }}" class="flex flex-wrap justify-between gap-2 rounded-2xl border border-line bg-white p-5 hover:bg-cream">
                    <span class="font-medium">{{ $course->position }}. {{ $course->title }}</span>
                    <span class="text-sm text-muted">{{ $course->trainer }} · {{ $course->meetings_count }} لقاء</span>
                </a></li>
            @endforeach
        </ul>

        <form method="POST" action="{{ route('admin.courses.store') }}" class="mt-8 grid gap-5 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            @csrf
            <h2 class="text-lg font-bold sm:col-span-2">إضافة دورة</h2>
            <x-text-field name="title" label="عنوان الدورة" required />
            <x-text-field name="trainer" label="المدرب" />
            <x-text-field name="trainer_email" label="بريد المدرب (لإرسال تقرير الدورة)" type="email" :ltr="true" />
            <div class="sm:col-span-2"><button type="submit" class="min-h-11 rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">إضافة</button></div>
        </form>
    </section>
@endsection
