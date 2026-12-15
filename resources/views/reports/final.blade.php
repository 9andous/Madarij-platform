@extends('layouts.app')

@section('title', 'التقرير الختامي')

@section('content')
    @php($fmt = fn ($v) => $v === null ? '—' : number_format($v, 2))
    <x-page-header :title="'التقرير الختامي · '.$cohort->name" :back="[route('reports.index'), 'التقارير والتصدير']" width="max-w-4xl">
        <p class="mt-2 text-sm text-muted">برنامج «مدارج» لإعداد الباحثات · {{ config('madarij.organization.agency') }} · {{ config('madarij.organization.library') }} · {{ now()->timezone('Asia/Riyadh')->format('Y-m-d') }}</p>
    </x-page-header>
    <article class="page-body mx-auto max-w-4xl px-5 py-10 leading-loose">

        <h2 class="mt-8 panel-title text-brand">من التقديم إلى التكريم</h2>
        <table class="data-table data-table-bordered mt-3">
            <tbody>
                @foreach (['submitted' => 'طلبات مرسلة', 'unmet' => 'غير مستوفية للشروط', 'tested' => 'أدّين اختبار الاجتياز', 'passed' => 'اجتزن الاختبار', 'trainees' => 'متدربات معتمدات', 'certificates' => 'أتممن الدورات بحضور 90% فأكثر', 'research' => 'بحوث مرفوعة', 'top' => 'البحوث العشرة', 'nominated' => 'مرشحة للنشر', 'winners' => 'فائزات'] as $key => $label)
                    <tr><td>{{ $label }}</td><td class="font-semibold" dir="ltr">{{ number_format($summary[$key]) }}</td></tr>
                @endforeach
            </tbody>
        </table>

        <h2 class="mt-8 panel-title text-brand">أثر البرنامج على المهارات</h2>
        <p>متوسط التحسن من 5 لمن أكملت القياسين ({{ $measure['both'] }}): <span dir="ltr" class="font-semibold">{{ $fmt($measure['improvement']) }}</span></p>
        <table class="data-table data-table-bordered mt-3">
            <thead><tr><th>المهارة</th><th>القبلي</th><th>البعدي</th><th>الفرق</th></tr></thead>
            <tbody>
                @foreach ($measure['skills'] as $row)
                    <tr><td>{{ $row['skill'] }}</td><td dir="ltr">{{ $fmt($row['pre']) }}</td><td dir="ltr">{{ $fmt($row['post']) }}</td><td dir="ltr">{{ $fmt($row['diff']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <p class="mt-8 text-sm text-muted">للحفظ PDF: اطبعي الصفحة واختاري «حفظ بصيغة PDF».</p>
    </article>
@endsection
