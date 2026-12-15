@extends('layouts.app')

@section('title', 'إشراف '.$research->code)

@section('content')
    @php($tz = 'Asia/Riyadh')
    @php($last = $research->versions->last())
    <x-page-header :title="$research->code" :title-ltr="true" :back="[route('supervision.index'), 'البحوث المسندة إليك']" width="max-w-4xl">
        <p class="mt-3"><span class="badge badge-brand">{{ \App\Models\Research::STATUSES[$research->status] }}</span></p>
    </x-page-header>
    <section class="page-body mx-auto max-w-4xl px-5 py-10">
        <x-flash />

        <h2 class="mt-6 panel-title">النسخ</h2>
        <ul class="mt-2 text-sm">
            @foreach ($research->versions as $v)
                <li class="flex justify-between"><a class="text-brand underline" href="{{ route('supervision.download', $v) }}">النسخة {{ $v->number }}</a><span>{{ ['approved' => 'اعتُمدت', 'returned' => 'أُعيدت'][$v->decision] ?? 'بانتظار قرارك' }}</span></li>
            @endforeach
        </ul>

        @if ($research->status === 'top10' && $last && $last->decision === null)
            <form method="POST" action="{{ route('supervision.decide', $research) }}" class="mt-4 flex flex-wrap gap-3">
                @csrf
                <button name="decision" value="approved" class="btn btn-primary">اعتماد النسخة ورفعها للتحكيم</button>
                <button name="decision" value="returned" class="btn btn-secondary">إعادتها للتعديل</button>
            </form>
        @endif

        <form method="POST" action="{{ route('supervision.note', $research) }}" class="mt-8 space-y-3 panel">
            @csrf
            <h2 class="panel-title">ملحوظة على النسخة الأخيرة</h2>
            <x-text-field name="paragraph" label="الفقرة أو الصفحة (اختياري)" />
            <textarea name="body" rows="3" required class="field" aria-label="نص الملحوظة"></textarea>
            <button class="btn btn-secondary">إضافة الملحوظة</button>
        </form>
        <ul class="mt-4 space-y-2 text-sm">
            @foreach ($research->notes as $n)
                <li class="panel panel-sm">@if ($n->paragraph)<span class="text-muted">{{ $n->paragraph }}: </span>@endif{{ $n->body }}</li>
            @endforeach
        </ul>

        <form method="POST" action="{{ route('supervision.session', $research) }}" class="mt-8 grid gap-3 panel sm:grid-cols-2">
            @csrf
            <h2 class="panel-title sm:col-span-2">جلسة إشراف على زوم</h2>
            <x-text-field name="starts_at" label="الموعد (بتوقيت الرياض)" type="datetime-local" :ltr="true" required />
            <x-text-field name="zoom_url" label="رابط زوم" type="url" :ltr="true" />
            <div class="sm:col-span-2"><button class="btn btn-secondary">إضافة الجلسة</button></div>
        </form>
        <ul class="mt-4 text-sm">
            @foreach ($research->sessions as $s)
                <li dir="ltr">{{ $s->starts_at->timezone($tz)->format('Y-m-d H:i') }}</li>
            @endforeach
        </ul>
    </section>
@endsection
