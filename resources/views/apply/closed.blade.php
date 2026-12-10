@extends('layouts.app')

@section('title', 'التقديم')

@section('content')
    <section class="mx-auto max-w-xl px-5 py-16 text-center">
        <h1 class="text-2xl font-bold">التقديم غير متاح الآن</h1>
        <p class="mt-4 leading-relaxed text-ink">{{ $reason }}</p>
        <a href="{{ route('home') }}" class="mt-8 inline-flex min-h-11 items-center rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">الصفحة الرئيسية</a>
    </section>
@endsection
