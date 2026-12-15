@extends('layouts.app')

@section('title', 'نتائج القياس القبلي والبعدي')

@section('content')
    @php($fmt = fn ($v) => $v === null ? '—' : number_format($v, 2))
    <x-page-header title="نتائج القياس القبلي والبعدي" subtitle="مقارنة نتائج المتدربات قبل الدورات وبعدها." width="max-w-5xl" />
    <section class="page-body mx-auto max-w-5xl px-5 py-10">
        <x-flash />

        <dl class="mt-6 grid gap-4 sm:grid-cols-3">
            <div class="stat"><dt class="text-sm text-muted">أكملن القبلي</dt><dd class="stat-value">{{ $results['pre_done'] }} من {{ $results['trainees'] }}</dd></div>
            <div class="stat"><dt class="text-sm text-muted">أكملن البعدي</dt><dd class="stat-value">{{ $results['post_done'] }} من {{ $results['trainees'] }}</dd></div>
            <div class="stat"><dt class="text-sm text-muted">متوسط التحسن من 5</dt><dd class="stat-value" dir="ltr">{{ $fmt($results['improvement']) }}</dd></div>
        </dl>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('measure.results.export') }}" class="btn btn-secondary">تنزيل النتائج (إكسل)</a>
            @if (auth()->user()->isAdmin() && $cohort->post_measure_opened_at === null && $cohort->isScreeningApproved())
                <form method="POST" action="{{ route('measure.results.open-post') }}">
                    @csrf
                    <label class="me-3 text-sm"><input type="checkbox" required class="me-1"> أؤكد فتح القياس البعدي للمتدربات</label>
                    <button type="submit" class="btn btn-primary">فتح القياس البعدي</button>
                </form>
            @elseif ($cohort->post_measure_opened_at)
                <span class="inline-flex min-h-11 items-center text-sm text-muted">القياس البعدي مفتوح منذ <span dir="ltr" class="ms-1">{{ $cohort->post_measure_opened_at->timezone('Asia/Riyadh')->format('Y-m-d') }}</span></span>
            @endif
        </div>

        <p class="mt-8 text-sm text-muted">المتوسطات لمن أكملت القياسين ({{ $results['both'] }}).</p>
        <div class="mt-3 table-wrap">
            <table class="data-table">
                <thead><tr><th>المهارة</th><th>القبلي</th><th>البعدي</th><th>الفرق</th></tr></thead>
                <tbody>
                    @foreach ($results['skills'] as $row)
                        <tr><td>{{ $row['skill'] }}</td><td dir="ltr">{{ $fmt($row['pre']) }}</td><td dir="ltr">{{ $fmt($row['post']) }}</td><td class="font-semibold" dir="ltr">{{ $fmt($row['diff']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="GET" class="mt-10 flex gap-3">
            <label for="q" class="sr-only">بحث بالاسم</label>
            <input id="q" name="q" value="{{ $search }}" placeholder="بحث بالاسم" class="field grow">
            <button class="btn btn-secondary">بحث</button>
        </form>
        <ul class="mt-4 list-panel">
            @forelse ($results['people'] as $p)
                <li class="flex flex-wrap justify-between gap-2 px-4 py-3 text-sm"><span>{{ $p['name'] }} <span class="text-muted" dir="ltr">{{ $p['reference'] }}</span></span><span class="text-muted">القبلي: {{ $p['pre'] ? 'مكتمل' : '—' }} · البعدي: {{ $p['post'] ? 'مكتمل' : '—' }}</span></li>
            @empty
                <li class="px-4 py-3 text-sm text-muted">لا نتائج.</li>
            @endforelse
        </ul>
    </section>
@endsection
