@extends('layouts.app')

@section('title', 'البحوث والتحكيم')

@section('content')
    <section class="mx-auto max-w-5xl px-5 py-12">
        <h1 class="text-2xl font-bold">البحوث والتحكيم</h1>
        @if (session('status'))
            <p class="mt-4 rounded-xl bg-cream px-4 py-3 text-ink" role="status">{{ session('status') }}</p>
        @endif
        @foreach (['ids', 'winners'] as $field)
            @error($field)<p class="mt-4 text-sm text-red-700">{{ $message }}</p>@enderror
        @endforeach

        @if (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('research.admin.settings') }}" class="mt-6 flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-5">
                @csrf
                <x-text-field name="research_due_at" label="آخر موعد لرفع البحث (بتوقيت الرياض)" type="datetime-local" :ltr="true" :value="$cohort->research_due_at?->timezone($tz)->format('Y-m-d\TH:i')" required />
                <x-text-field name="ceremony_at" label="موعد حفل التكريم (لتذكير القياس البعدي)" type="datetime-local" :ltr="true" :value="$cohort->ceremony_at?->timezone($tz)->format('Y-m-d\TH:i')" />
                <button class="min-h-12 rounded-xl border border-brand px-5 text-brand">حفظ</button>
            </form>
        @endif

        <form method="POST" action="{{ route('research.admin.pick') }}" class="mt-8">
            @csrf
            <div class="overflow-x-auto rounded-2xl border border-line bg-white">
                <table class="w-full text-sm">
                    <thead class="bg-mist text-right"><tr><th class="px-3 py-3">اختيار</th><th class="px-3 py-3">الرمز</th><th class="px-3 py-3">الباحثة</th><th class="px-3 py-3">الحالة</th><th class="px-3 py-3">الملف</th><th class="px-3 py-3">التحكيم</th></tr></thead>
                    <tbody>
                        @foreach ($researches as $r)
                            <tr class="border-t border-line align-top">
                                <td class="px-3 py-2"><input type="checkbox" name="ids[]" value="{{ $r->id }}" @checked($r->inTopTen()) @disabled(! $cohort->isResearchClosed() || ! in_array($r->user_id, $trainees, true) || $researches->contains(fn ($x) => $x->inTopTen()))></td>
                                <td class="px-3 py-2" dir="ltr">{{ $r->code }}</td>
                                <td class="px-3 py-2">{{ $names[$r->user_id] ?? '—' }}</td>
                                <td class="px-3 py-2">{{ \App\Models\Research::STATUSES[$r->status] }}</td>
                                <td class="px-3 py-2">@if ($r->versions->last())<a class="text-brand underline" href="{{ route('research.admin.download', $r->versions->last()) }}">النسخة {{ $r->versions->last()->number }}</a>@endif</td>
                                <td class="px-3 py-2">
                                    @foreach ($r->reviews as $rev)
                                        <div>{{ $rev->submitted_at ? (\App\Models\Review::RECOMMENDATIONS[$rev->recommendation].' · '.array_sum($rev->scores).' من '.(5 * count($rev->scores))) : 'بانتظار المحكّم' }}</div>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @unless (! $cohort->isResearchClosed() || $researches->contains(fn ($x) => $x->inTopTen()))
                <button class="mt-4 min-h-12 rounded-xl bg-brand px-7 font-semibold text-white hover:bg-brand-2">اعتماد البحوث العشرة</button>
            @endunless
        </form>

        @foreach ($researches->filter(fn ($r) => $r->inTopTen()) as $r)
            <div class="mt-6 rounded-2xl border border-line bg-white p-5">
                <p class="font-medium"><span dir="ltr">{{ $r->code }}</span> · {{ $names[$r->user_id] ?? '' }} · {{ \App\Models\Research::STATUSES[$r->status] }}</p>
                @if (auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('research.admin.assign', $r) }}" class="mt-3 flex flex-wrap items-end gap-3 text-sm">
                        @csrf
                        <label>المشرف
                            <select name="supervisor_id" class="mt-1 block min-h-11 rounded-xl border border-line px-3">
                                <option value="">—</option>
                                @foreach ($supervisors as $s)<option value="{{ $s->id }}" @selected($r->supervisor_id === $s->id)>{{ $s->name }}</option>@endforeach
                            </select>
                        </label>
                        <label>المحكّمون
                            <select name="reviewer_ids[]" multiple class="mt-1 block min-h-11 rounded-xl border border-line px-3">
                                @foreach ($reviewers as $rv)<option value="{{ $rv->id }}" @selected($r->reviews->contains('reviewer_id', $rv->id))>{{ $rv->name }}</option>@endforeach
                            </select>
                        </label>
                        <button class="min-h-11 rounded-xl border border-brand px-4 text-brand">حفظ الإسناد</button>
                    </form>
                @endif
                @if (auth()->user()->isAdmin() && $r->status === 'under_review' && $r->reviews->whereNotNull('submitted_at')->isNotEmpty())
                    <form method="POST" action="{{ route('research.admin.nominate', $r) }}" class="mt-3">@csrf<button class="min-h-11 rounded-xl border border-brand px-4 text-sm text-brand">ترشيح للنشر</button></form>
                @endif
            </div>
        @endforeach

        @php($pool = $researches->where('status', 'nominated')->whereIn('user_id', $trainees))
        @if (auth()->user()->isAdmin() && $pool->isNotEmpty() && ! $researches->contains('status', 'winner'))
            <form method="POST" action="{{ route('research.admin.winners') }}" class="mt-8 rounded-2xl border border-line bg-white p-6">
                @csrf
                <h2 class="font-bold">اعتماد الفائزات الثلاث</h2>
                @foreach ($pool as $r)
                    <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="ids[]" value="{{ $r->id }}"> <span dir="ltr">{{ $r->code }}</span> {{ $names[$r->user_id] ?? '' }}</label>
                @endforeach
                <button class="mt-4 min-h-12 rounded-xl bg-brand px-7 font-semibold text-white">اعتماد الفائزات</button>
            </form>
        @endif
    </section>
@endsection
