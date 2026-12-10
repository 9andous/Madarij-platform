@extends('layouts.app')

@section('title', 'التقرير الختامي')

@section('content')
    @php($fmt = fn ($v) => $v === null ? '—' : number_format($v, 2))
    <article class="mx-auto max-w-3xl px-5 py-12 leading-loose">
        <h1 class="text-2xl font-bold">التقرير الختامي · {{ $cohort->name }}</h1>
        <p class="text-sm text-muted">برنامج «مدارج» لإعداد الباحثات · {{ config('madarij.organization.agency') }} · {{ config('madarij.organization.library') }} · {{ now()->timezone('Asia/Riyadh')->format('Y-m-d') }}</p>

        <h2 class="mt-8 text-lg font-bold text-brand">من التقديم إلى التكريم</h2>
        <table class="mt-3 w-full border border-line text-sm">
            <tbody>
                @foreach (['submitted' => 'طلبات مرسلة', 'unmet' => 'غير مستوفية للشروط', 'tested' => 'أدّين اختبار الاجتياز', 'passed' => 'اجتزن الاختبار', 'trainees' => 'متدربات معتمدات', 'certificates' => 'أتممن الدورات بحضور 90% فأكثر', 'research' => 'بحوث مرفوعة', 'top' => 'البحوث العشرة', 'nominated' => 'مرشحة للنشر', 'winners' => 'فائزات'] as $key => $label)
                    <tr class="border-t border-line"><td class="px-3 py-2">{{ $label }}</td><td class="px-3 py-2 font-semibold" dir="ltr">{{ number_format($summary[$key]) }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <h2 class="mt-8 text-lg font-bold text-brand">أثر البرنامج على المهارات</h2>
        <p>متوسط التحسن من 5 لمن أكملت القياسين ({{ $measure['both'] }}): <span dir="ltr" class="font-semibold">{{ $fmt($measure['improvement']) }}</span></p>
        <table class="mt-3 w-full border border-line text-sm">
            <thead class="bg-mist text-right"><tr><th class="px-3 py-2">المهارة</th><th class="px-3 py-2">القبلي</th><th class="px-3 py-2">البعدي</th><th class="px-3 py-2">الفرق</th></tr></thead>
            <tbody>
                @foreach ($measure['skills'] as $row)
                    <tr class="border-t border-line"><td class="px-3 py-2">{{ $row['skill'] }}</td><td class="px-3 py-2" dir="ltr">{{ $fmt($row['pre']) }}</td><td class="px-3 py-2" dir="ltr">{{ $fmt($row['post']) }}</td><td class="px-3 py-2" dir="ltr">{{ $fmt($row['diff']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <p class="mt-8 text-sm text-muted">للحفظ PDF: اطبعي الصفحة واختاري «حفظ بصيغة PDF».</p>
    </article>
@endsection
