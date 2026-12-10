@extends('layouts.app')

@section('title', 'تسجيل الحضور والتقييم')

@section('content')
    <section class="mx-auto max-w-lg px-5 py-12">
        <h1 class="text-2xl font-bold">تسجيل الحضور والتقييم</h1>
        <p class="mt-1 text-muted">{{ $meeting->course->title }}</p>
        <p class="mt-2 text-sm text-muted">لا يُحتسب الحضور إلا بعد إرسال التقييم، ولا تُعدَّل الإجابات بعد الإرسال.</p>

        <form method="POST" action="{{ route('attend.submit', $meeting) }}" class="mt-6 space-y-5">
            @csrf
            <div>
                <label for="code" class="block font-medium text-brand">رمز اللقاء (أربعة أرقام يعلنه المدرب)</label>
                <input id="code" name="code" inputmode="numeric" maxlength="4" dir="ltr" required value="{{ old('code') }}" class="mt-2 block min-h-12 w-full rounded-xl border border-line px-4 text-center text-2xl tracking-[0.5em]">
                @error('code')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            @foreach ($questions as $i => $q)
                @php($n = $i + 1)
                <fieldset class="rounded-2xl border border-line bg-white p-4">
                    <legend class="px-1 text-sm text-muted">{{ $q['about'] === 'course' ? 'الدورة' : 'المدرب' }}</legend>
                    <p class="font-medium">{{ $q['text'] }}</p>
                    <div class="mt-2 flex gap-2">
                        @for ($v = 1; $v <= 5; $v++)
                            <label class="flex min-h-11 min-w-11 cursor-pointer items-center justify-center gap-1 rounded-xl border border-line px-3"><input type="radio" name="ratings[{{ $n }}]" value="{{ $v }}" @checked((int) old("ratings.$n") === $v) class="accent-brand"><span dir="ltr">{{ $v }}</span></label>
                        @endfor
                    </div>
                    @error("ratings.$n")<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </fieldset>
            @endforeach
            <div>
                <label for="note" class="block font-medium text-brand">ملاحظة للمدرب (اختيارية، تصل دون اسمكِ)</label>
                <textarea id="note" name="note" rows="3" maxlength="1000" class="mt-2 block w-full rounded-xl border border-line px-4 py-3">{{ old('note') }}</textarea>
            </div>
            <button type="submit" class="min-h-12 w-full rounded-xl bg-brand font-semibold text-white hover:bg-brand-2">إرسال التقييم وتسجيل الحضور</button>
        </form>
    </section>
@endsection
