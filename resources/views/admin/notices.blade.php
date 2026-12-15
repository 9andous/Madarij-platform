@extends('layouts.app')

@section('title', 'قوالب الإشعارات')

@section('content')
    <x-page-header title="قوالب الإشعارات" subtitle="عدّلي عنوان الإشعار ونصه. اتركي الحقلين فارغين للعودة إلى النص الأصلي. الكلمات بين القوسين { } تُستبدل آلياً، ويُضاف رابط الدخول في آخر الرسالة." width="max-w-4xl" />
    <section class="page-body mx-auto max-w-4xl px-5 py-10">
        <x-flash />

        @foreach (\App\Support\Notices::EDITABLE as $key => [$label, $vars])
            @php($t = $templates->get($key))
            <form method="POST" action="{{ route('admin.notices.save') }}" class="mt-6 space-y-3 panel">
                @csrf
                <input type="hidden" name="key" value="{{ $key }}">
                <h2 class="panel-title">{{ $label }} <span class="text-sm font-normal text-muted">{{ $t ? '(معدّل)' : '(النص الأصلي)' }}</span></h2>
                @if ($vars)
                    <p class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
                        <span>تُستبدل آلياً:</span>
                        @foreach ($vars as $v)
                            <code class="badge badge-muted font-mono" dir="ltr">{{ '{'.$v.'}' }}</code>
                        @endforeach
                    </p>
                @endif
                <input name="subject" value="{{ $t->subject ?? '' }}" placeholder="العنوان" aria-label="العنوان" class="field">
                <textarea name="body" rows="4" placeholder="النص" aria-label="النص" class="field">{{ $t->body ?? '' }}</textarea>
                <button class="btn btn-secondary">حفظ</button>
            </form>
        @endforeach
    </section>
@endsection
