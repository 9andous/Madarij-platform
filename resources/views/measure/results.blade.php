@extends('layouts.app')

@section('title', 'نتائج القياس القبلي والبعدي')

@section('content')
    @php($fmt = fn ($v) => $v === null ? '—' : number_format($v, 2))
    <section class="mx-auto max-w-5xl px-5 py-12">
        <h1 class="text-2xl font-bold">نتائج القياس القبلي والبعدي</h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        <dl class="mt-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">أكملن القبلي</dt><dd class="font-display text-2xl font-bold text-brand">{{ $results['pre_done'] }} من {{ $results['trainees'] }}</dd></div>
            <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">أكملن البعدي</dt><dd class="font-display text-2xl font-bold text-brand">{{ $results['post_done'] }} من {{ $results['trainees'] }}</dd></div>
            <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">متوسط التحسن من 5</dt><dd class="font-display text-2xl font-bold text-brand" dir="ltr">{{ $fmt($results['improvement']) }}</dd></div>
        </dl>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('measure.results.export') }}" class="inline-flex min-h-11 items-center rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">تنزيل النتائج (إكسل)</a>
            @if (auth()->user()->isAdmin() && $cohort->post_measure_opened_at === null && $cohort->isScreeningApproved())
                <form method="POST" action="{{ route('measure.results.open-post') }}">
                    @csrf
                    <label class="me-3 text-sm"><input type="checkbox" required class="me-1"> أؤكد فتح القياس البعدي للمتدربات</label>
                    <button type="submit" class="min-h-11 rounded-xl bg-brand px-5 font-semibold text-white hover:bg-brand-2">فتح القياس البعدي</button>
                </form>
            @elseif ($cohort->post_measure_opened_at)
                <span class="inline-flex min-h-11 items-center text-sm text-muted">القياس البعدي مفتوح منذ <span dir="ltr" class="ms-1">{{ $cohort->post_measure_opened_at->timezone('Asia/Riyadh')->format('Y-m-d') }}</span></span>
            @endif
        </div>

        <p class="mt-8 text-sm text-muted">المتوسطات لمن أكملت القياسين ({{ $results['both'] }}).</p>
        <div class="mt-3 overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-sm">
                <thead class="bg-mist text-right"><tr><th class="px-3 py-3">المهارة</th><th class="px-3 py-3">القبلي</th><th class="px-3 py-3">البعدي</th><th class="px-3 py-3">الفرق</th></tr></thead>
                <tbody>
                    @foreach ($results['skills'] as $row)
                        <tr class="border-t border-line"><td class="px-3 py-2">{{ $row['skill'] }}</td><td class="px-3 py-2" dir="ltr">{{ $fmt($row['pre']) }}</td><td class="px-3 py-2" dir="ltr">{{ $fmt($row['post']) }}</td><td class="px-3 py-2 font-semibold" dir="ltr">{{ $fmt($row['diff']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="GET" class="mt-10 flex gap-3">
            <label for="q" class="sr-only">بحث بالاسم</label>
            <input id="q" name="q" value="{{ $search }}" placeholder="بحث بالاسم" class="min-h-11 grow rounded-xl border border-line px-4">
            <button class="min-h-11 rounded-xl border border-brand px-5 text-brand">بحث</button>
        </form>
        <ul class="mt-4 divide-y divide-line rounded-2xl border border-line bg-white">
            @forelse ($results['people'] as $p)
                <li class="flex flex-wrap justify-between gap-2 px-4 py-3 text-sm"><span>{{ $p['name'] }} <span class="text-muted" dir="ltr">{{ $p['reference'] }}</span></span><span class="text-muted">القبلي: {{ $p['pre'] ? 'مكتمل' : '—' }} · البعدي: {{ $p['post'] ? 'مكتمل' : '—' }}</span></li>
            @empty
                <li class="px-4 py-3 text-sm text-muted">لا نتائج.</li>
            @endforelse
        </ul>
    </section>
@endsection
