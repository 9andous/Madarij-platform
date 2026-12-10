@extends('layouts.app')

@section('title', 'اختبار الاجتياز')

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-12">
        <div class="sticky top-16 z-30 flex items-center justify-between rounded-2xl border border-line bg-white/95 px-5 py-3 backdrop-blur">
            <h1 class="text-lg font-bold">اختبار الاجتياز</h1>
            <p class="font-display text-lg text-brand" aria-live="polite">
                الوقت المتبقي: <span data-countdown="{{ $attempt->secondsLeft() }}" dir="ltr">{{ gmdate('i:s', $attempt->secondsLeft()) }}</span>
            </p>
        </div>
        <p class="mt-4 text-sm text-muted">تُحفظ كل إجابة فور اختيارها. ينتهي الاختبار تلقائياً عند انتهاء الوقت.</p>
        <p class="mt-1 text-sm text-gold" data-autosave-status aria-live="polite"></p>

        <form method="POST" action="{{ route('test.answer') }}" class="mt-6 space-y-4" data-test-form>
            @csrf
            @foreach ($questions as $i => $question)
                <fieldset class="rounded-2xl border border-line bg-white p-5">
                    <legend class="sr-only">العبارة {{ $i + 1 }}</legend>
                    <p class="leading-relaxed"><span class="font-display font-semibold text-gold">{{ $i + 1 }}.</span> {{ $question->statement }}</p>
                    <div class="mt-3 flex gap-2">
                        @foreach (['1' => 'صح', '0' => 'خطأ'] as $value => $label)
                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-line px-5 has-checked:border-brand has-checked:bg-cream">
                                <input type="radio" name="answers[{{ $question->id }}]" value="{{ $value }}" class="accent-brand"
                                    @checked(isset($answers[$question->id]) && (string) (int) $answers[$question->id] === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="inline-flex min-h-12 items-center rounded-xl border border-brand px-6 font-medium text-brand hover:bg-cream">حفظ الإجابات</button>
                <button type="submit" name="finish" value="1" data-finish class="inline-flex min-h-12 items-center rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">إنهاء الاختبار</button>
            </div>
        </form>
    </section>
@endsection
