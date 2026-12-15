@extends('layouts.app')

@section('title', 'تقرير المدرب')

@section('content')
    @php($fmt = fn ($v) => $v === null ? '—' : number_format($v, 2))
    <x-page-header title="تقرير التغذية الراجعة" :subtitle="$course->title.' · '.$course->trainer" :back="[route('admin.courses.show', $course), $course->title]" width="max-w-4xl">
        <p class="mt-1 text-sm text-muted">عدد الحاضرات: {{ $attendees }}. لا تظهر أسماء المتدربات في هذا التقرير.</p>
    </x-page-header>
    <article class="page-body mx-auto max-w-4xl px-5 py-10">
        <table class="data-table data-table-bordered mt-6">
            <thead><tr><th>السؤال</th><th>المتوسط</th><th>1</th><th>2</th><th>3</th><th>4</th><th>5</th></tr></thead>
            <tbody>
                @foreach ($averages as $row)
                    <tr><td>{{ $row['text'] }}</td><td dir="ltr">{{ $fmt($row['avg']) }}</td>@foreach ($row['dist'] as $n)<td dir="ltr">{{ $n }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
        <h2 class="mt-8 panel-title">ملاحظات المتدربات</h2>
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
