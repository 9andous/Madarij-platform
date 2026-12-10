@extends('layouts.app')

@section('title', 'التحكيم')

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-12">
        <h1 class="text-2xl font-bold">البحوث المسندة للتحكيم</h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif
        <ul class="mt-6 space-y-3">
            @forelse ($reviews as $review)
                <li><a href="{{ route('reviews.show', $review) }}" class="flex justify-between rounded-2xl border border-line bg-white p-5 hover:bg-cream"><span dir="ltr">{{ $review->research->code }}</span><span class="text-sm text-muted">{{ $review->submitted_at ? 'أُرسل التحكيم' : 'بانتظار تحكيمك' }}</span></a></li>
            @empty
                <li class="text-muted">لا بحوث مسندة بعد.</li>
            @endforelse
        </ul>
    </section>
@endsection
