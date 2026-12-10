@extends('layouts.app')

@section('title', 'التقديم')

@section('content')
    <section class="mx-auto max-w-xl px-5 py-16">
        <h1 class="text-2xl font-bold">استمارة التقديم</h1>
        <p class="mt-2 text-muted">قبل البدء: البرنامج للسعوديات فقط.</p>
        <form method="POST" action="{{ route('apply.nationality') }}" class="mt-8 space-y-6">
            @csrf
            <x-radio-group name="nationality" label="الجنسية" :options="['saudi' => 'سعودية', 'other' => 'غير سعودية']" />
            <button type="submit" class="min-h-12 w-full rounded-xl bg-brand font-semibold text-white hover:bg-brand-2">متابعة</button>
        </form>
    </section>
@endsection
