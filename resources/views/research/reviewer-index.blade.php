@extends('layouts.app')

@section('title', 'التحكيم')

@section('content')
    <x-page-header title="البحوث المسندة للتحكيم" subtitle="البحوث المطلوب تحكيمها ونماذج التقييم." width="max-w-4xl" />
    <section class="page-body mx-auto max-w-4xl px-5 py-10">
        <x-flash />
        <ul class="mt-6 space-y-3">
            @forelse ($reviews as $review)
                <li><a href="{{ route('reviews.show', $review) }}" class="list-card"><span dir="ltr">{{ $review->research->code }}</span><span class="text-sm text-muted">{{ $review->submitted_at ? 'أُرسل التحكيم' : 'بانتظار تحكيمك' }}</span></a></li>
            @empty
                <li class="empty-state">لا بحوث مسندة بعد.</li>
            @endforelse
        </ul>
    </section>
@endsection
