@extends('layouts.app')

@section('title', 'البحوث والتحكيم')

@section('content')
    <x-page-header title="البحوث والتحكيم" subtitle="متابعة البحوث وإسناد الإشراف والتحكيم والفائزات." />
    <section class="page-body mx-auto max-w-6xl px-5 py-10">
        <x-flash />
        @foreach (['ids', 'winners'] as $field)
            @error($field)<p class="mt-4 text-sm text-red-700">{{ $message }}</p>@enderror
        @endforeach

        @if (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('research.admin.settings') }}" class="mt-6 flex flex-wrap items-end gap-3 panel">
                @csrf
                <x-text-field name="research_due_at" label="آخر موعد لرفع البحث (بتوقيت الرياض)" type="datetime-local" :ltr="true" :value="$cohort->research_due_at?->timezone($tz)->format('Y-m-d\TH:i')" required />
                <x-text-field name="ceremony_at" label="موعد حفل التكريم (لتذكير القياس البعدي)" type="datetime-local" :ltr="true" :value="$cohort->ceremony_at?->timezone($tz)->format('Y-m-d\TH:i')" />
                <button class="btn btn-secondary">حفظ</button>
            </form>
        @endif

        <form method="POST" action="{{ route('research.admin.pick') }}" class="mt-8">
            @csrf
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>اختيار</th><th>الرمز</th><th>الباحثة</th><th>الحالة</th><th>الملف</th><th>التحكيم</th></tr></thead>
                    <tbody>
                        @forelse ($researches as $r)
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $r->id }}" @checked($r->inTopTen()) @disabled(! $cohort->isResearchClosed() || ! in_array($r->user_id, $trainees, true) || $researches->contains(fn ($x) => $x->inTopTen()))></td>
                                <td dir="ltr">{{ $r->code }}</td>
                                <td>{{ $names[$r->user_id] ?? '—' }}</td>
                                <td>{{ \App\Models\Research::STATUSES[$r->status] }}</td>
                                <td>@if ($r->versions->last())<a class="text-brand underline" href="{{ route('research.admin.download', $r->versions->last()) }}">النسخة {{ $r->versions->last()->number }}</a>@endif</td>
                                <td>
                                    @foreach ($r->reviews as $rev)
                                        <div>{{ $rev->submitted_at ? (\App\Models\Review::RECOMMENDATIONS[$rev->recommendation].' · '.array_sum($rev->scores).' من '.(5 * count($rev->scores))) : 'بانتظار المحكّم' }}</div>
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-muted">لم تُرفع بحوث بعد. تظهر هنا بعد رفع المتدربات بحوثهن.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @unless (! $cohort->isResearchClosed() || $researches->contains(fn ($x) => $x->inTopTen()))
                <button class="btn btn-primary mt-4">اعتماد البحوث العشرة</button>
            @endunless
        </form>

        @foreach ($researches->filter(fn ($r) => $r->inTopTen()) as $r)
            <div class="mt-6 panel">
                <p class="font-medium"><span dir="ltr">{{ $r->code }}</span> · {{ $names[$r->user_id] ?? '' }} · {{ \App\Models\Research::STATUSES[$r->status] }}</p>
                @if (auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('research.admin.assign', $r) }}" class="mt-3 flex flex-wrap items-end gap-3 text-sm">
                        @csrf
                        <label>المشرف
                            <select name="supervisor_id" class="field field-sm mt-1">
                                <option value="">—</option>
                                @foreach ($supervisors as $s)<option value="{{ $s->id }}" @selected($r->supervisor_id === $s->id)>{{ $s->name }}</option>@endforeach
                            </select>
                        </label>
                        <label>المحكّمون
                            <select name="reviewer_ids[]" multiple class="field field-sm mt-1">
                                @foreach ($reviewers as $rv)<option value="{{ $rv->id }}" @selected($r->reviews->contains('reviewer_id', $rv->id))>{{ $rv->name }}</option>@endforeach
                            </select>
                        </label>
                        <button class="btn btn-secondary btn-sm">حفظ الإسناد</button>
                    </form>
                @endif
                @if (auth()->user()->isAdmin() && $r->status === 'under_review' && $r->reviews->whereNotNull('submitted_at')->isNotEmpty())
                    <form method="POST" action="{{ route('research.admin.nominate', $r) }}" class="mt-3">@csrf<button class="btn btn-secondary btn-sm">ترشيح للنشر</button></form>
                @endif
            </div>
        @endforeach

        @php($pool = $researches->where('status', 'nominated')->whereIn('user_id', $trainees))
        @if (auth()->user()->isAdmin() && $pool->isNotEmpty() && ! $researches->contains('status', 'winner'))
            <form method="POST" action="{{ route('research.admin.winners') }}" class="mt-8 panel">
                @csrf
                <h2 class="panel-title">اعتماد الفائزات الثلاث</h2>
                @foreach ($pool as $r)
                    <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="ids[]" value="{{ $r->id }}"> <span dir="ltr">{{ $r->code }}</span> {{ $names[$r->user_id] ?? '' }}</label>
                @endforeach
                <button class="btn btn-primary mt-4">اعتماد الفائزات</button>
            </form>
        @endif
    </section>
@endsection
