@extends('layouts.app')

@section('title', 'التكليفات والخطة البحثية')

@section('content')
    <x-page-header title="التكليفات والخطة البحثية" subtitle="التكليفات المطلوبة ومتابعة تسليمها." width="max-w-5xl" />
    <section class="page-body mx-auto max-w-5xl px-5 py-10">
        <x-flash />

        <form method="POST" action="{{ route('admin.assignments.store') }}" class="mt-6 grid gap-5 panel sm:grid-cols-3">
            @csrf
            <div>
                <label for="kind" class="block font-medium text-brand">النوع</label>
                <select id="kind" name="kind" class="field mt-2">
                    @foreach (\App\Models\Assignment::KINDS as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-text-field name="title" label="العنوان" required />
            <x-text-field name="due_at" label="آخر موعد (بتوقيت الرياض)" type="datetime-local" :ltr="true" required />
            <div class="sm:col-span-3">
                <label for="description" class="block font-medium text-brand">الوصف</label>
                <textarea id="description" name="description" rows="3" class="field mt-2">{{ old('description') }}</textarea>
            </div>
            <div class="sm:col-span-3"><button class="btn btn-primary">إضافة وإبلاغ المتدربات</button></div>
        </form>

        @if ($assignments->isEmpty())
            <p class="empty-state mt-8">لا تكليفات بعد. يظهر هنا كل تكليف تضيفينه مع حالة تسليم كل متدربة.</p>
        @endif
        @foreach ($assignments as $assignment)
            @php($byUser = $assignment->submissions->keyBy('user_id'))
            <div class="mt-8 panel">
                <div class="flex flex-wrap justify-between gap-2">
                    <h2 class="panel-title">{{ \App\Models\Assignment::KINDS[$assignment->kind] }}: {{ $assignment->title }}</h2>
                    <p class="text-sm text-muted">آخر موعد <span dir="ltr">{{ $assignment->due_at->timezone($tz)->format('Y-m-d H:i') }}</span></p>
                </div>
                <p class="mt-2 text-sm">مرسلة {{ $byUser->count() }} · متأخرة {{ $assignment->submissions->where('is_late', true)->count() }} · ناقصة {{ $trainees->count() - $byUser->count() }}</p>
                <ul class="mt-3 divide-y divide-line text-sm">
                    @foreach ($trainees as $t)
                        @php($s = $byUser->get($t->user_id))
                        <li class="flex justify-between py-2"><span>{{ $t->full_name }}</span>
                            @if ($s)
                                <a href="{{ route('admin.submissions.download', $s) }}" class="text-brand underline">{{ $s->is_late ? 'متأخر' : 'مرسل' }}</a>
                            @else
                                <span class="text-red-700">ناقص</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </section>
@endsection
