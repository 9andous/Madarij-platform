@extends('layouts.app')

@section('title', 'التقارير والتصدير')

@section('content')
    <section class="mx-auto max-w-4xl px-5 py-12">
        <h1 class="text-2xl font-bold">التقارير والتصدير</h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        <dl class="mt-6 grid gap-3 sm:grid-cols-5">
            @foreach (['submitted' => 'طلبات مرسلة', 'tested' => 'أدّين الاختبار', 'trainees' => 'متدربات', 'research' => 'بحوث مرفوعة', 'winners' => 'فائزات'] as $key => $label)
                <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">{{ $label }}</dt><dd class="font-display text-2xl font-bold text-brand">{{ number_format($summary[$key]) }}</dd></div>
            @endforeach
        </dl>

        <h2 class="mt-10 text-lg font-bold">ملفات للإكسل</h2>
        @php($reports = ['applications' => 'الطلبات', 'trainees' => 'قائمة المتدربات بالدرجات', 'test' => 'نتائج الاختبار وأصعب العبارات', 'attendance' => 'الحضور', 'evaluations' => 'تقييم الدورات والمدربين', 'assignments' => 'التكليفات', 'judging' => 'التحكيم'])
        <ul class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach ($reports as $key => $label)
                @if (auth()->user()->isAdmin() || in_array($key, ['applications', 'trainees', 'test'], true))
                    <li><a href="{{ route('reports.export', $key) }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">{{ $label }}</a></li>
                @endif
            @endforeach
            <li><a href="{{ route('measure.results.export') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">القياس القبلي والبعدي</a></li>
        </ul>

        @if (auth()->user()->isAdmin())
            <a href="{{ route('reports.final') }}" class="mt-8 flex min-h-12 items-center justify-center rounded-xl bg-brand px-6 font-semibold text-white hover:bg-brand-2">التقرير الختامي للدفعة</a>

            <form method="POST" action="{{ route('reports.notice') }}" class="mt-10 space-y-4 rounded-2xl border border-line bg-white p-6">
                @csrf
                <h2 class="text-lg font-bold">إشعار جماعي بالبريد</h2>
                <label class="block">المستلمات
                    <select name="group" class="mt-2 block min-h-12 w-full rounded-xl border border-line bg-white px-4">
                        <option value="applicants">كل من أرسلت طلبها</option>
                        <option value="trainees">المتدربات</option>
                        <option value="top10">صاحبات البحوث العشرة</option>
                    </select>
                </label>
                <x-text-field name="subject" label="العنوان" required />
                <label class="block">النص
                    <textarea name="body" rows="5" required class="mt-2 block w-full rounded-xl border border-line px-4 py-3">{{ old('body') }}</textarea>
                </label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" required> راجعتُ النص والمستلمات قبل الإرسال</label>
                <button class="min-h-12 rounded-xl bg-brand px-7 font-semibold text-white">إرسال</button>
            </form>
        @endif
    </section>
@endsection
