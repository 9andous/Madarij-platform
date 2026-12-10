@extends('layouts.app')

@section('title', 'رموز الاسترداد')

@section('content')
    <section class="mx-auto max-w-lg px-5 py-16">
        <h1 class="text-2xl font-bold">فُعّل التحقق بخطوتين</h1>
        <p class="mt-2 leading-relaxed text-muted">احفظي رموز الاسترداد التالية في مكان آمن. كل رمز يصلح مرة واحدة إن فقدتِ جهاز المصادقة، ولن تظهر مرة أخرى.</p>
        <ul class="mt-6 grid grid-cols-2 gap-3 rounded-xl border border-line bg-white p-5 font-mono text-brand" dir="ltr">
            @foreach ($codes as $code)
                <li>{{ $code }}</li>
            @endforeach
        </ul>
        <a href="{{ route('dashboard') }}" class="mt-8 inline-flex min-h-12 items-center rounded-xl bg-brand px-6 font-semibold text-white hover:bg-brand-2">متابعة</a>
    </section>
@endsection
