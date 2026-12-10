@extends('layouts.app')

@section('title', 'إشراف '.$research->code)

@section('content')
    @php($tz = 'Asia/Riyadh')
    @php($last = $research->versions->last())
    <section class="mx-auto max-w-3xl px-5 py-12">
        <a href="{{ route('supervision.index') }}" class="text-sm text-brand underline">البحوث المسندة</a>
        <h1 class="mt-3 text-2xl font-bold" dir="ltr">{{ $research->code }}</h1>
        <p class="text-muted">{{ \App\Models\Research::STATUSES[$research->status] }}</p>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        <h2 class="mt-6 font-bold">النسخ</h2>
        <ul class="mt-2 text-sm">
            @foreach ($research->versions as $v)
                <li class="flex justify-between"><a class="text-brand underline" href="{{ route('supervision.download', $v) }}">النسخة {{ $v->number }}</a><span>{{ ['approved' => 'اعتُمدت', 'returned' => 'أُعيدت'][$v->decision] ?? 'بانتظار قرارك' }}</span></li>
            @endforeach
        </ul>

        @if ($research->status === 'top10' && $last && $last->decision === null)
            <form method="POST" action="{{ route('supervision.decide', $research) }}" class="mt-4 flex flex-wrap gap-3">
                @csrf
                <button name="decision" value="approved" class="min-h-11 rounded-xl bg-brand px-5 font-semibold text-white">اعتماد النسخة ورفعها للتحكيم</button>
                <button name="decision" value="returned" class="min-h-11 rounded-xl border border-brand px-5 text-brand">إعادتها للتعديل</button>
            </form>
        @endif

        <form method="POST" action="{{ route('supervision.note', $research) }}" class="mt-8 space-y-3 rounded-2xl border border-line bg-white p-5">
            @csrf
            <h2 class="font-bold">ملحوظة على النسخة الأخيرة</h2>
            <x-text-field name="paragraph" label="الفقرة أو الصفحة (اختياري)" />
            <textarea name="body" rows="3" required class="block w-full rounded-xl border border-line px-4 py-3" aria-label="نص الملحوظة"></textarea>
            <button class="min-h-11 rounded-xl border border-brand px-5 text-brand">إضافة الملحوظة</button>
        </form>
        <ul class="mt-4 space-y-2 text-sm">
            @foreach ($research->notes as $n)
                <li class="rounded-xl border border-line bg-white p-3">@if ($n->paragraph)<span class="text-muted">{{ $n->paragraph }}: </span>@endif{{ $n->body }}</li>
            @endforeach
        </ul>

        <form method="POST" action="{{ route('supervision.session', $research) }}" class="mt-8 grid gap-3 rounded-2xl border border-line bg-white p-5 sm:grid-cols-2">
            @csrf
            <h2 class="font-bold sm:col-span-2">جلسة إشراف على زوم</h2>
            <x-text-field name="starts_at" label="الموعد (بتوقيت الرياض)" type="datetime-local" :ltr="true" required />
            <x-text-field name="zoom_url" label="رابط زوم" type="url" :ltr="true" />
            <div class="sm:col-span-2"><button class="min-h-11 rounded-xl border border-brand px-5 text-brand">إضافة الجلسة</button></div>
        </form>
        <ul class="mt-4 text-sm">
            @foreach ($research->sessions as $s)
                <li dir="ltr">{{ $s->starts_at->timezone($tz)->format('Y-m-d H:i') }}</li>
            @endforeach
        </ul>
    </section>
@endsection
