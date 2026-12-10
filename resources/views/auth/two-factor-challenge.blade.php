@extends('layouts.app')

@section('title', 'التحقق بخطوتين')

@section('content')
    <section class="mx-auto max-w-md px-5 py-16">
        <h1 class="text-2xl font-bold">التحقق بخطوتين</h1>
        <p class="mt-2 text-muted">أدخلي الرمز الظاهر في تطبيق المصادقة.</p>

        <form method="POST" action="{{ route('two-factor.challenge.submit') }}" class="mt-8 space-y-4" novalidate>
            @csrf
            <div>
                <label for="code" class="block font-medium text-brand">رمز التطبيق</label>
                <input id="code" name="code" type="text" autocomplete="one-time-code" inputmode="numeric" maxlength="6" dir="ltr"
                    class="mt-2 block min-h-12 w-full rounded-xl border border-line bg-white px-4 text-center text-2xl tracking-[0.5em] focus:border-brand"
                    @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code')
                    <p id="code-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <details class="rounded-xl border border-line bg-white px-4 py-3">
                <summary class="min-h-11 cursor-pointer content-center text-sm text-brand">فقدتِ الجهاز؟ استعملي رمز استرداد</summary>
                <label for="recovery_code" class="mt-3 block text-sm font-medium text-brand">رمز الاسترداد</label>
                <input id="recovery_code" name="recovery_code" type="text" autocomplete="off" dir="ltr"
                    class="mt-2 block min-h-12 w-full rounded-xl border border-line bg-white px-4 text-left focus:border-brand">
            </details>
            <button type="submit" class="min-h-12 w-full rounded-xl bg-brand font-semibold text-white hover:bg-brand-2">تحقق</button>
        </form>
    </section>
@endsection
