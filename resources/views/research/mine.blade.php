@extends('layouts.app')

@section('title', 'بحثي')

@section('content')
    @php($tz = 'Asia/Riyadh')
    <section class="mx-auto max-w-3xl px-5 py-12">
        <a href="{{ route('journey') }}" class="text-sm text-brand underline">رحلتي</a>
        <h1 class="mt-3 text-2xl font-bold">بحثي</h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        @if ($research === null)
            <p class="mt-4 leading-relaxed">يُرفع البحث كاملاً بصورته النهائية مرة واحدة @if ($cohort->research_due_at) قبل <span dir="ltr">{{ $cohort->research_due_at->timezone($tz)->format('Y-m-d H:i') }}</span> بتوقيت مكة المكرمة @endif. ملف PDF أو وورد.</p>
        @else
            <p class="mt-4">الحالة: <span class="font-semibold text-brand">{{ \App\Models\Research::STATUSES[$research->status] }}</span></p>
            <ul class="mt-3 text-sm">
                @foreach ($research->versions as $v)
                    <li>النسخة {{ $v->number }} · <span dir="ltr">{{ $v->created_at->timezone($tz)->format('Y-m-d') }}</span> · {{ ['approved' => 'اعتُمدت للتحكيم', 'returned' => 'أُعيدت للتعديل'][$v->decision] ?? 'قيد المراجعة' }}</li>
                @endforeach
            </ul>
        @endif

        @if ($research === null || ($research->status === 'top10' && $research->versions->last()?->decision === 'returned'))
            <form method="POST" action="{{ route('research.upload') }}" enctype="multipart/form-data" class="mt-6 space-y-3 rounded-2xl border border-line bg-white p-6">
                @csrf
                <input type="file" name="file" accept=".pdf,.doc,.docx" required class="block text-sm">
                @error('file')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                <button type="submit" class="min-h-12 rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">{{ $research === null ? 'رفع البحث' : 'رفع النسخة المعدلة' }}</button>
            </form>
        @endif

        @if ($research?->inTopTen())
            <h2 class="mt-10 text-lg font-bold">الإشراف</h2>
            <h3 class="mt-4 font-medium">جلسات الإشراف</h3>
            <ul class="mt-2 text-sm">
                @forelse ($research->sessions as $s)
                    <li class="flex justify-between"><span dir="ltr">{{ $s->starts_at->timezone($tz)->format('Y-m-d H:i') }}</span>@if ($s->zoom_url)<a href="{{ $s->zoom_url }}" target="_blank" rel="noopener noreferrer" class="text-brand underline">رابط زوم</a>@endif</li>
                @empty
                    <li class="text-muted">لا جلسات بعد.</li>
                @endforelse
            </ul>
            <h3 class="mt-6 font-medium">ملحوظات المشرف</h3>
            <ul class="mt-2 space-y-2 text-sm">
                @forelse ($research->notes as $n)
                    <li class="rounded-xl border border-line bg-white p-3">@if ($n->paragraph)<span class="text-muted">{{ $n->paragraph }}: </span>@endif{{ $n->body }}</li>
                @empty
                    <li class="text-muted">لا ملحوظات بعد.</li>
                @endforelse
            </ul>
        @endif
    </section>
@endsection
