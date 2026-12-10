@extends('layouts.app')

@section('title', 'رمز الدخول')

@section('content')
    <section class="mx-auto max-w-md px-5 py-16">
        <h1 class="text-2xl font-bold">أدخلي رمز الدخول</h1>
        @if (session('status'))
            <p class="mt-3 rounded-xl bg-cream px-4 py-3 text-sm text-ink" role="status">{{ session('status') }}</p>
        @endif
        <p class="mt-3 text-sm text-muted">أُرسل إلى <span dir="ltr">{{ $email }}</span>، وصلاحيته {{ config('madarij.auth.code_ttl_minutes') }} دقائق.</p>

        <form method="POST" action="{{ route('login.verify.submit') }}" class="mt-8 space-y-4" novalidate>
            @csrf
            <div>
                <label for="code" class="block font-medium text-brand">الرمز</label>
                <input id="code" name="code" type="text" required autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" dir="ltr"
                    class="mt-2 block min-h-12 w-full rounded-xl border border-line bg-white px-4 text-center text-2xl tracking-[0.5em] focus:border-brand"
                    @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code')
                    <p id="code-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="min-h-12 w-full rounded-xl bg-brand font-semibold text-white hover:bg-brand-2">دخول</button>
        </form>

        <p class="mt-6 text-sm"><a href="{{ route('login') }}" class="text-brand underline underline-offset-4">طلب رمز جديد أو تغيير البريد</a></p>
    </section>
@endsection
