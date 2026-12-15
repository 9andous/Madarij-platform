@extends('layouts.app')

@section('title', 'البحوث المسندة')

@section('content')
    <x-page-header title="البحوث المسندة إليك" subtitle="البحوث التي تشرفين عليها وملاحظاتك عليها." width="max-w-4xl" />
    <section class="page-body mx-auto max-w-4xl px-5 py-10">
        <ul class="mt-6 space-y-3">
            @forelse ($researches as $r)
                <li><a href="{{ route('supervision.show', $r) }}" class="list-card"><span dir="ltr">{{ $r->code }}</span><span class="text-sm text-muted">{{ \App\Models\Research::STATUSES[$r->status] }} · {{ $r->versions->count() }} نسخة</span></a></li>
            @empty
                <li class="empty-state">لا بحوث مسندة بعد.</li>
            @endforelse
        </ul>
    </section>
@endsection
