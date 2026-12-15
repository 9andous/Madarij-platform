@extends('layouts.app')

@section('title', 'تحكيم '.$code)

@section('content')
    <x-page-header :title="'تحكيم البحث '.$code" subtitle="التحكيم دون كشف الاسم: لا تظهر هنا بيانات الباحثة." :back="[route('reviews.index'), 'البحوث المسندة للتحكيم']" width="max-w-3xl" />
    <section class="page-body mx-auto max-w-3xl px-5 py-10">
        @if ($version)
            <a href="{{ route('reviews.download', $review) }}" class="btn btn-secondary mt-4">تنزيل البحث</a>
        @endif

        @if ($review->submitted_at)
            <p class="mt-8 rounded-2xl border border-brand bg-mist p-5">أُرسل تحكيمك: {{ \App\Models\Review::RECOMMENDATIONS[$review->recommendation] }}.</p>
        @else
            <form method="POST" action="{{ route('reviews.submit', $review) }}" class="mt-8 space-y-4">
                @csrf
                @foreach ($criteria as $i => $criterion)
                    @php($n = $i + 1)
                    <fieldset class="panel panel-sm">
                        <legend class="px-1 font-medium">{{ $criterion }}</legend>
                        <div class="mt-2 flex gap-2">
                            @for ($v = 1; $v <= 5; $v++)
                                <label class="flex min-h-11 min-w-11 items-center justify-center gap-1 rounded-xl border border-line px-3"><input type="radio" name="scores[{{ $n }}]" value="{{ $v }}" class="accent-brand"><span dir="ltr">{{ $v }}</span></label>
                            @endfor
                        </div>
                        @error("scores.$n")<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach
                <fieldset class="panel panel-sm">
                    <legend class="px-1 font-medium">التوصية</legend>
                    @foreach (\App\Models\Review::RECOMMENDATIONS as $value => $label)
                        <label class="mt-2 flex items-center gap-2"><input type="radio" name="recommendation" value="{{ $value }}" class="accent-brand"> {{ $label }}</label>
                    @endforeach
                    @error('recommendation')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </fieldset>
                <textarea name="notes" rows="4" class="field" aria-label="ملحوظات" placeholder="ملحوظات"></textarea>
                <button class="btn btn-primary">إرسال التحكيم</button>
            </form>
        @endif
    </section>
@endsection
