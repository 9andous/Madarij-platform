@extends('layouts.app')

@section('title', 'التقارير والتصدير')

@section('content')
    <x-page-header title="التقارير والتصدير" subtitle="الإحصاءات وتصدير البيانات والتقرير الختامي." width="max-w-5xl">
        @if (auth()->user()->isAdmin())
            <x-slot:actions>
                <a href="{{ route('reports.final') }}" class="btn btn-primary">التقرير الختامي للدفعة</a>
            </x-slot:actions>
        @endif
    </x-page-header>
    <section class="page-body mx-auto max-w-5xl px-5 py-10">
        <x-flash />

        <dl class="mt-6 grid gap-3 sm:grid-cols-5">
            @foreach (['submitted' => 'طلبات مرسلة', 'tested' => 'أدّين الاختبار', 'trainees' => 'متدربات', 'research' => 'بحوث مرفوعة', 'winners' => 'فائزات'] as $key => $label)
                <div class="stat"><dt class="text-sm text-muted">{{ $label }}</dt><dd class="stat-value">{{ number_format($summary[$key]) }}</dd></div>
            @endforeach
        </dl>

        <h2 class="mt-10 panel-title">ملفات للإكسل</h2>
        @php($reports = ['applications' => 'الطلبات', 'trainees' => 'قائمة المتدربات بالدرجات', 'test' => 'نتائج الاختبار وأصعب العبارات', 'attendance' => 'الحضور', 'evaluations' => 'تقييم الدورات والمدربين', 'assignments' => 'التكليفات', 'judging' => 'التحكيم'])
        <ul class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach ($reports as $key => $label)
                @if (auth()->user()->isAdmin() || in_array($key, ['applications', 'trainees', 'test'], true))
                    <li><a href="{{ route('reports.export', $key) }}" class="list-card"><span class="flex items-center gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-mist text-brand" aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg></span><span class="font-medium text-brand">{{ $label }}</span></span><span class="badge badge-muted">Excel</span></a></li>
                @endif
            @endforeach
            <li><a href="{{ route('measure.results.export') }}" class="list-card"><span class="flex items-center gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-mist text-brand" aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg></span><span class="font-medium text-brand">القياس القبلي والبعدي</span></span><span class="badge badge-muted">Excel</span></a></li>
        </ul>

        @if (auth()->user()->isAdmin())

            <form method="POST" action="{{ route('reports.notice') }}" class="mt-10 space-y-4 panel">
                @csrf
                <h2 class="panel-title">إشعار جماعي بالبريد</h2>
                <label class="block">المستلمات
                    <select name="group" class="field mt-2">
                        <option value="applicants">كل من أرسلت طلبها</option>
                        <option value="trainees">المتدربات</option>
                        <option value="top10">صاحبات البحوث العشرة</option>
                    </select>
                </label>
                <x-text-field name="subject" label="العنوان" required />
                <label class="block">النص
                    <textarea name="body" rows="5" required class="field mt-2">{{ old('body') }}</textarea>
                </label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" required> راجعتُ النص والمستلمات قبل الإرسال</label>
                <button class="btn btn-primary">إرسال</button>
            </form>
        @endif
    </section>
@endsection
