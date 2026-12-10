@extends('layouts.app')

@section('title', \App\Models\Measurement::KINDS[$kind])

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-12">
        <h1 class="text-2xl font-bold">{{ \App\Models\Measurement::KINDS[$kind] }}</h1>
        <p class="mt-2 leading-relaxed text-muted">إجاباتكِ لا تؤثر في تقييمكِ، وتُستخدم لقياس أثر البرنامج. {{ config('madarij.measure.question') }}، من 1 ({{ $scale[1] }}) إلى 5 ({{ $scale[5] }}).</p>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif

        @if ($measurement->isSubmitted())
            <p class="mt-8 rounded-2xl border border-brand bg-mist p-6">أرسلتِ هذا القياس يوم <span dir="ltr">{{ $measurement->submitted_at->timezone('Asia/Riyadh')->format('Y-m-d') }}</span>، ولا يُعدَّل بعد الإرسال.</p>
        @else
            <form method="POST" action="{{ route('measure.submit', $kind) }}" data-autosave="{{ route('measure.autosave', $kind) }}" class="mt-8 space-y-4">
                @csrf
                @foreach ($skills as $i => $skill)
                    @php($n = $i + 1)
                    <fieldset id="skill-{{ $n }}" class="rounded-2xl border bg-white p-5 {{ $errors->has('skill_'.$n) ? 'border-red-700' : 'border-line' }}">
                        <legend class="px-1 text-sm text-muted">المهارة {{ $n }} من {{ count($skills) }}</legend>
                        <p class="font-medium">{{ $skill }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($scale as $value => $label)
                                <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-line px-3">
                                    <input type="radio" name="ratings[{{ $n }}]" value="{{ $value }}" @checked(($measurement->ratings[(string) $n] ?? null) === $value) class="accent-brand">
                                    <span dir="ltr">{{ $value }}</span> <span class="text-sm text-muted">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('skill_'.$n)
                            <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </fieldset>
                @endforeach
                <p class="text-sm text-muted" data-autosave-status aria-live="polite"></p>
                <button type="submit" class="min-h-12 rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">إرسال القياس</button>
            </form>
        @endif
    </section>
@endsection
