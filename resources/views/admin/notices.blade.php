@extends('layouts.app')

@section('title', 'قوالب الإشعارات')

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-12">
        <h1 class="text-2xl font-bold">قوالب الإشعارات</h1>
        <p class="mt-2 text-sm text-muted">عدّلي عنوان الإشعار ونصه. اتركي الحقلين فارغين للعودة إلى النص الأصلي. الكلمات بين القوسين { } تُستبدل آلياً، ويُضاف رابط الدخول في آخر الرسالة.</p>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        @foreach (\App\Support\Notices::EDITABLE as $key => [$label, $vars])
            @php($t = $templates->get($key))
            <form method="POST" action="{{ route('admin.notices.save') }}" class="mt-6 space-y-3 rounded-2xl border border-line bg-white p-5">
                @csrf
                <input type="hidden" name="key" value="{{ $key }}">
                <h2 class="font-bold">{{ $label }} <span class="text-sm font-normal text-muted">{{ $t ? '(معدّل)' : '(النص الأصلي)' }}</span></h2>
                @if ($vars)
                    <p class="text-xs text-muted" dir="ltr">{{ collect($vars)->map(fn ($v) => '{'.$v.'}')->implode(' ') }}</p>
                @endif
                <input name="subject" value="{{ $t->subject ?? '' }}" placeholder="العنوان" aria-label="العنوان" class="block min-h-11 w-full rounded-xl border border-line px-4">
                <textarea name="body" rows="4" placeholder="النص" aria-label="النص" class="block w-full rounded-xl border border-line px-4 py-3">{{ $t->body ?? '' }}</textarea>
                <button class="min-h-11 rounded-xl border border-brand px-5 text-brand">حفظ</button>
            </form>
        @endforeach
    </section>
@endsection
