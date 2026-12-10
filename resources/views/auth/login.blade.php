@extends('layouts.app')

@section('title', 'الدخول')

@section('content')
    <section class="mx-auto max-w-md px-5 py-16">
        <h1 class="text-2xl font-bold">الدخول إلى منصة مدارج</h1>
        <p class="mt-2 text-muted">اكتبي بريدكِ الإلكتروني، وسنرسل إليه رمزاً من ستة أرقام. لا كلمة مرور.</p>

        <form method="POST" action="{{ route('login.send') }}" class="mt-8 space-y-4" novalidate>
            @csrf
            <div>
                <label for="email" class="block font-medium text-brand">البريد الإلكتروني</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" dir="ltr"
                    class="mt-2 block min-h-12 w-full rounded-xl border border-line bg-white px-4 text-left focus:border-brand"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')
                    <p id="email-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            @if (\App\Support\Auth\Turnstile::enabled())
                <div class="cf-turnstile" data-sitekey="{{ config('madarij.turnstile.site_key') }}" data-language="ar"></div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" async defer></script>
            @endif
            <button type="submit" class="min-h-12 w-full rounded-xl bg-brand font-semibold text-white hover:bg-brand-2">أرسلي رمز الدخول</button>
        </form>
    </section>
@endsection
