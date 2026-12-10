@extends('layouts.app')

@section('title', 'تقرير المدرب')

@section('content')
    @php($fmt = fn ($v) => $v === null ? '—' : number_format($v, 2))
    <article class="mx-auto max-w-3xl px-5 py-12">
        <h1 class="text-2xl font-bold">تقرير التغذية الراجعة</h1>
        <p class="mt-1">{{ $course->title }} · {{ $course->trainer }}</p>
        <p class="text-sm text-muted">عدد الحاضرات: {{ $attendees }}. لا تظهر أسماء المتدربات في هذا التقرير.</p>
        <table class="mt-6 w-full border border-line text-sm">
            <thead class="bg-mist text-right"><tr><th class="px-3 py-2">السؤال</th><th class="px-3 py-2">المتوسط</th><th class="px-3 py-2">1</th><th class="px-3 py-2">2</th><th class="px-3 py-2">3</th><th class="px-3 py-2">4</th><th class="px-3 py-2">5</th></tr></thead>
            <tbody>
                @foreach ($averages as $row)
                    <tr class="border-t border-line"><td class="px-3 py-2">{{ $row['text'] }}</td><td class="px-3 py-2" dir="ltr">{{ $fmt($row['avg']) }}</td>@foreach ($row['dist'] as $n)<td class="px-3 py-2" dir="ltr">{{ $n }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
        <h2 class="mt-8 font-bold">ملاحظات المتدربات</h2>
        <ul class="mt-3 list-disc space-y-2 ps-6">
            @forelse ($notes as $note)
                <li>{{ $note }}</li>
            @empty
                <li class="text-muted">لا ملاحظات.</li>
            @endforelse
        </ul>
        <p class="mt-8 text-sm text-muted">للحفظ PDF: اطبعي الصفحة واختاري «حفظ بصيغة PDF».</p>
    </article>
@endsection
