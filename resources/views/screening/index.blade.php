@extends('layouts.app')

@section('title', 'لوحة الفرز')

@section('content')
    @php($rows = $result['rows'])
    @php($settings = $result['settings'])
    @php($selected = collect($rows)->whereNotNull('seat'))
    @php($eligible = collect($rows)->where('eligible', true))
    <section class="mx-auto max-w-6xl px-5 py-12">
        <h1 class="text-2xl font-bold">لوحة الفرز · {{ $cohort->name }}</h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        <dl class="mt-6 grid gap-4 sm:grid-cols-4">
            <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">طلبات مرسلة</dt><dd class="font-display text-2xl font-bold text-brand">{{ number_format(count($rows)) }}</dd></div>
            <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">مستوفية</dt><dd class="font-display text-2xl font-bold text-brand">{{ number_format($eligible->count()) }}</dd></div>
            <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">غير مستوفية</dt><dd class="font-display text-2xl font-bold text-brand">{{ number_format(count($rows) - $eligible->count()) }}</dd></div>
            <div class="rounded-xl border border-line bg-white p-4 text-center"><dt class="text-sm text-muted">مقاعد مشغولة من {{ $settings['trainees'] }}</dt><dd class="font-display text-2xl font-bold text-brand">{{ number_format($selected->count()) }}</dd></div>
        </dl>

        <h2 class="mt-10 text-lg font-bold">الحصص</h2>
        <ul class="mt-3 grid gap-3 sm:grid-cols-4">
            @foreach (\App\Support\Screening\Screening::CATEGORIES as $key => $label)
                <li class="rounded-xl border border-line bg-white p-4">
                    <p class="font-medium">{{ $label }}</p>
                    <p class="mt-1 text-sm text-muted">{{ $result['filled'][$key] }} من {{ $settings['quotas'][$key] ?? 0 }} · المستوفيات {{ $eligible->where('category', $key)->count() }}</p>
                </li>
            @endforeach
        </ul>
        @php($transfers = $selected->where('seat', 'transfer')->count())
        @if ($transfers > 0)
            <p class="mt-3 text-sm text-muted">نُقل {{ $transfers }} مقعداً من حصص لم تكتمل إلى أعلى الدرجات في الفئات الأخرى.</p>
        @endif

        <div class="mt-10 overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-sm">
                <caption class="sr-only">الطلبات مرتبة بالدرجة</caption>
                <thead class="bg-mist text-right">
                    <tr>
                        <th class="px-3 py-3">#</th>
                        <th class="px-3 py-3">الطلب</th>
                        <th class="px-3 py-3">الاسم</th>
                        <th class="px-3 py-3">الفئة</th>
                        <th class="px-3 py-3">الاختبار</th>
                        <th class="px-3 py-3">المؤهل</th>
                        <th class="px-3 py-3">الدورات</th>
                        <th class="px-3 py-3">التقدير</th>
                        <th class="px-3 py-3">المجموع</th>
                        <th class="px-3 py-3">الحالة</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $i => $row)
                        @php($a = $row['application'])
                        @php($b = $row['breakdown'])
                        <tr class="border-t border-line {{ in_array($a->id, $result['ties'], true) ? 'bg-gold-soft' : '' }}">
                            <td class="px-3 py-2" dir="ltr">{{ $row['eligible'] ? $i + 1 : '—' }}</td>
                            <td class="px-3 py-2" dir="ltr"><a class="text-brand underline" href="{{ route('screening.show', $a) }}">{{ $a->reference }}</a></td>
                            <td class="px-3 py-2">{{ $a->full_name }}</td>
                            <td class="px-3 py-2">{{ \App\Support\Screening\Screening::CATEGORIES[$row['category']] ?? $row['category'] }}</td>
                            <td class="px-3 py-2" dir="ltr">{{ $b ? number_format($b['test'], 2) : '—' }}</td>
                            <td class="px-3 py-2" dir="ltr">{{ $b['qualification'] ?? '—' }}</td>
                            <td class="px-3 py-2" dir="ltr">{{ $b['courses'] ?? '—' }}</td>
                            <td class="px-3 py-2" dir="ltr">{{ $b['grade'] ?? '—' }}</td>
                            <td class="px-3 py-2 font-semibold" dir="ltr">{{ $b ? number_format($b['total'], 2) : '—' }}</td>
                            <td class="px-3 py-2">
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
                    @endforeach
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('screening.approve') }}" class="mt-8 space-y-4 rounded-2xl border border-line bg-white p-6">
            @csrf
            <h2 class="text-lg font-bold">اعتماد قائمة المتدربات</h2>
            @if ($result['ties'] !== [])
                <p class="rounded-xl bg-gold-soft px-4 py-3 text-sm">في القائمة متعادلات في المجموع عند حد المقاعد (مظللة في الجدول). رُتّبن بالمؤهل ثم التقدير ثم الاختبار ثم الدورات ثم أسبقية الإرسال.</p>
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
                <button type="submit" class="min-h-12 rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">اعتماد قائمة المتدربات ({{ $selected->count() }})</button>
            @else
                <p class="text-sm text-muted">{{ $blocker }}</p>
            @endif
        </form>
    </section>
@endsection
