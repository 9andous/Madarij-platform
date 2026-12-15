@extends('layouts.app')

@section('title', 'لوحة الفرز')

@section('content')
    @php($rows = $result['rows'])
    @php($settings = $result['settings'])
    @php($selected = collect($rows)->whereNotNull('seat'))
    @php($eligible = collect($rows)->where('eligible', true))
    <x-page-header title="لوحة الفرز" subtitle="مراجعة الطلبات وترتيبها واعتماد قائمة المقبولات.">
        <p class="mt-3"><span class="badge badge-gold">{{ $cohort->name }}</span></p>
    </x-page-header>
    <section class="page-body mx-auto max-w-6xl px-5 py-10">
        <x-flash />

        <dl class="mt-6 grid gap-4 sm:grid-cols-4">
            <div class="stat"><dt class="text-sm text-muted">طلبات مرسلة</dt><dd class="stat-value">{{ number_format(count($rows)) }}</dd></div>
            <div class="stat"><dt class="text-sm text-muted">مستوفية</dt><dd class="stat-value">{{ number_format($eligible->count()) }}</dd></div>
            <div class="stat"><dt class="text-sm text-muted">غير مستوفية</dt><dd class="stat-value">{{ number_format(count($rows) - $eligible->count()) }}</dd></div>
            <div class="stat"><dt class="text-sm text-muted">مقاعد مشغولة من {{ $settings['trainees'] }}</dt><dd class="stat-value">{{ number_format($selected->count()) }}</dd></div>
        </dl>

        <h2 class="mt-10 panel-title">الحصص</h2>
        <ul class="mt-3 grid gap-3 sm:grid-cols-4">
            @foreach (\App\Support\Screening\Screening::CATEGORIES as $key => $label)
                <li class="panel panel-sm">
                    <p class="font-medium">{{ $label }}</p>
                    <p class="mt-1 text-sm text-muted">{{ $result['filled'][$key] }} من {{ $settings['quotas'][$key] ?? 0 }} · المستوفيات {{ $eligible->where('category', $key)->count() }}</p>
                </li>
            @endforeach
        </ul>
        @php($transfers = $selected->where('seat', 'transfer')->count())
        @if ($transfers > 0)
            <p class="mt-3 text-sm text-muted">نُقل {{ $transfers }} مقعداً من حصص لم تكتمل إلى أعلى الدرجات في الفئات الأخرى.</p>
        @endif

        <div class="mt-10 table-wrap">
            <table class="data-table">
                <caption class="sr-only">الطلبات مرتبة بالدرجة</caption>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>الطلب</th>
                        <th>الاسم</th>
                        <th>الفئة</th>
                        <th>الاختبار</th>
                        <th>المؤهل</th>
                        <th>الدورات</th>
                        <th>التقدير</th>
                        <th>المجموع</th>
                        <th>الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $i => $row)
                        @php($a = $row['application'])
                        @php($b = $row['breakdown'])
                        <tr class="{{ in_array($a->id, $result['ties'], true) ? 'bg-gold-soft' : '' }}">
                            <td dir="ltr">{{ $row['eligible'] ? $i + 1 : '—' }}</td>
                            <td dir="ltr"><a class="text-brand underline" href="{{ route('screening.show', $a) }}">{{ $a->reference }}</a></td>
                            <td>{{ $a->full_name }}</td>
                            <td>{{ \App\Support\Screening\Screening::CATEGORIES[$row['category']] ?? $row['category'] }}</td>
                            <td dir="ltr">{{ $b ? number_format($b['test'], 2) : '—' }}</td>
                            <td dir="ltr">{{ $b['qualification'] ?? '—' }}</td>
                            <td dir="ltr">{{ $b['courses'] ?? '—' }}</td>
                            <td dir="ltr">{{ $b['grade'] ?? '—' }}</td>
                            <td class="font-semibold" dir="ltr">{{ $b ? number_format($b['total'], 2) : '—' }}</td>
                            <td>
                                @if ($row['seat'] === 'quota')
                                    <span class="text-brand">مقعد الحصة</span>
                                @elseif ($row['seat'] === 'transfer')
                                    <span class="text-brand">مقعد منقول</span>
                                @elseif ($row['eligible'])
                                    <span class="text-muted">خارج المقاعد</span>
                                @else
                                    <span class="text-red-700">{{ \App\Support\Screening\Screening::REASONS[$row['reason']] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="py-10 text-center text-muted">لا طلبات مرسلة بعد. تظهر هنا مرتبة بالدرجة بعد إرسالها.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('screening.approve') }}" class="mt-8 space-y-4 panel">
            @csrf
            <h2 class="panel-title">اعتماد قائمة المتدربات</h2>
            @if ($result['ties'] !== [])
                <p class="alert alert-warning text-sm">في القائمة متعادلات في المجموع عند حد المقاعد (مظللة في الجدول). رُتّبن بالمؤهل ثم التقدير ثم الاختبار ثم الدورات ثم أسبقية الإرسال.</p>
                <label class="flex items-center gap-3"><input type="checkbox" name="ties_reviewed" value="1" class="size-5"> راجعتُ المتعادلات عند الحد</label>
                @error('ties_reviewed')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            @endif
            @error('approve')
                <p class="text-sm text-red-700">{{ $message }}</p>
            @enderror
            @if ($canApprove)
                <p class="text-sm text-muted">الاعتماد نهائي: تُبلَّغ المقبولات وغير المقبولات بالبريد، ولا يتغير الفرز بعده.</p>
                <button type="submit" class="btn btn-primary">اعتماد قائمة المتدربات ({{ $selected->count() }})</button>
            @else
                <p class="text-sm text-muted">{{ $blocker }}</p>
            @endif
        </form>
    </section>
@endsection
