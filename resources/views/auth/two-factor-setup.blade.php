@extends('layouts.app')

@section('title', 'تفعيل التحقق بخطوتين')

@section('content')
    <section class="mx-auto max-w-lg px-5 py-16">
        <h1 class="text-2xl font-bold">تفعيل التحقق بخطوتين</h1>
        <p class="mt-2 leading-relaxed text-muted">حسابات فريق البرنامج تحتاج خطوة ثانية عند كل دخول. افتحي تطبيق مصادقة (مثل تطبيقات Google أو Microsoft أو أي تطبيق يدعم الرموز المؤقتة)، ثم أضيفي حساباً جديداً بإدخال المفتاح التالي يدوياً.</p>

        <div class="mt-6 rounded-xl border border-line bg-white p-5">
            <p class="text-sm text-muted">المفتاح</p>
            <p class="mt-2 font-mono text-lg tracking-wider text-brand" dir="ltr">{{ $secret }}</p>
            <p class="mt-4 text-sm text-muted">أو هذا الرابط إن كان تطبيقكِ يقبله</p>
            <p class="mt-2 break-all font-mono text-xs text-ink" dir="ltr">{{ $uri }}</p>
        </div>

        <form method="POST" action="{{ route('two-factor.setup.submit') }}" class="mt-8 space-y-4" novalidate>
            @csrf
            <div>
                <label for="code" class="block font-medium text-brand">الرمز الظاهر في التطبيق</label>
                <input id="code" name="code" type="text" required autocomplete="one-time-code" inputmode="numeric" maxlength="6" dir="ltr"
                    class="mt-2 block min-h-12 w-full rounded-xl border border-line bg-white px-4 text-center text-2xl tracking-[0.5em] focus:border-brand"
                    @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code')
                    <p id="code-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="min-h-12 w-full rounded-xl bg-brand font-semibold text-white hover:bg-brand-2">تفعيل</button>
        </form>
    </section>
@endsection
