@extends('layouts.app')

@section('title', 'الدورات واللقاءات')

@section('content')
    <x-page-header title="الدورات واللقاءات والحضور" subtitle="جدول الدورات ورموز اللقاءات وسجل الحضور." width="max-w-4xl" />
    <section class="page-body mx-auto max-w-4xl px-5 py-10">
        <x-flash />

        @if ($courses->isEmpty())
            <form method="POST" action="{{ route('admin.courses.seed') }}" class="mt-6">
                @csrf
                <button type="submit" class="btn btn-primary">إضافة الدورات الثماني المعتمدة</button>
            </form>
        @endif

        <ul class="mt-6 space-y-3">
            @foreach ($courses as $course)
                <li><a href="{{ route('admin.courses.show', $course) }}" class="list-card group">
                    <span class="flex min-w-0 items-center gap-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gold-soft font-display font-semibold text-gold transition-colors group-hover:bg-gold group-hover:text-white">{{ $course->position }}</span>
                        <span class="min-w-0">
                            <span class="block font-semibold text-brand">{{ $course->title }}</span>
                            <span class="mt-0.5 block text-sm text-muted">{{ $course->trainer ?: '—' }}</span>
                        </span>
                    </span>
                    <span @class(['badge shrink-0', 'badge-brand' => $course->meetings_count > 0, 'badge-muted' => $course->meetings_count === 0])>{{ $course->meetings_count }} لقاء</span>
                </a></li>
            @endforeach
        </ul>

        <form method="POST" action="{{ route('admin.courses.store') }}" class="mt-8 grid gap-5 panel sm:grid-cols-2">
            @csrf
            <h2 class="panel-title sm:col-span-2">إضافة دورة</h2>
            <x-text-field name="title" label="عنوان الدورة" required />
            <x-text-field name="trainer" label="المدرب" />
            <x-text-field name="trainer_email" label="بريد المدرب (لإرسال تقرير الدورة)" type="email" :ltr="true" />
            <div class="sm:col-span-2"><button type="submit" class="btn btn-secondary">إضافة</button></div>
        </form>
    </section>
@endsection
