@extends('layouts.app')

@section('title', 'تحكيم '.$code)

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-12">
        <a href="{{ route('reviews.index') }}" class="text-sm text-brand underline">البحوث المسندة</a>
        <h1 class="mt-3 text-2xl font-bold">تحكيم البحث <span dir="ltr">{{ $code }}</span></h1>
        <p class="mt-2 text-sm text-muted">التحكيم دون كشف الاسم: لا تظهر هنا بيانات الباحثة.</p>
        @if ($version)
            <a href="{{ route('reviews.download', $review) }}" class="mt-4 inline-flex min-h-11 items-center rounded-xl border border-brand px-5 text-brand">تنزيل البحث</a>
        @endif

        @if ($review->submitted_at)
            <p class="mt-8 rounded-2xl border border-brand bg-mist p-5">أُرسل تحكيمك: {{ \App\Models\Review::RECOMMENDATIONS[$review->recommendation] }}.</p>
        @else
            <form method="POST" action="{{ route('reviews.submit', $review) }}" class="mt-8 space-y-4">
                @csrf
                @foreach ($criteria as $i => $criterion)
                    @php($n = $i + 1)
                    <fieldset class="rounded-2xl border border-line bg-white p-4">
                        <legend class="px-1 font-medium">{{ $criterion }}</legend>
                        <div class="mt-2 flex gap-2">
                            @for ($v = 1; $v <= 5; $v++)
                                <label class="flex min-h-11 min-w-11 items-center justify-center gap-1 rounded-xl border border-line px-3"><input type="radio" name="scores[{{ $n }}]" value="{{ $v }}" class="accent-brand"><span dir="ltr">{{ $v }}</span></label>
                            @endfor
                        </div>
                        @error("scores.$n")<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach
                <fieldset class="rounded-2xl border border-line bg-white p-4">
                    <legend class="px-1 font-medium">التوصية</legend>
                    @foreach (\App\Models\Review::RECOMMENDATIONS as $value => $label)
                        <label class="mt-2 flex items-center gap-2"><input type="radio" name="recommendation" value="{{ $value }}" class="accent-brand"> {{ $label }}</label>
                    @endforeach
                    @error('recommendation')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </fieldset>
                <textarea name="notes" rows="4" class="block w-full rounded-xl border border-line px-4 py-3" aria-label="ملحوظات" placeholder="ملحوظات"></textarea>
                <button class="min-h-12 rounded-xl bg-brand px-7 font-semibold text-white">إرسال التحكيم</button>
            </form>
        @endif
    </section>
@endsection
