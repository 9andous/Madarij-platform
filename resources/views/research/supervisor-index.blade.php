@extends('layouts.app')

@section('title', 'البحوث المسندة')

@section('content')
    <section class="mx-auto max-w-3xl px-5 py-12">
        <h1 class="text-2xl font-bold">البحوث المسندة إليك</h1>
        <ul class="mt-6 space-y-3">
            @forelse ($researches as $r)
                <li><a href="{{ route('supervision.show', $r) }}" class="flex justify-between rounded-2xl border border-line bg-white p-5 hover:bg-cream"><span dir="ltr">{{ $r->code }}</span><span class="text-sm text-muted">{{ \App\Models\Research::STATUSES[$r->status] }} · {{ $r->versions->count() }} نسخة</span></a></li>
            @empty
                <li class="text-muted">لا بحوث مسندة بعد.</li>
            @endforelse
        </ul>
    </section>
@endsection
