@extends('layouts.app')

@section('title', 'التقديم')

@section('content')
    <section class="mx-auto max-w-xl px-5 py-16">
        <h1 class="text-2xl font-bold">استمارة التقديم</h1>
        <p class="mt-2 text-muted">قبل البدء: البرنامج للسعوديات فقط.</p>
        <form method="POST" action="{{ route('apply.nationality') }}" class="mt-8 space-y-6">
            @csrf
            <x-radio-group name="nationality" label="الجنسية" :options="['saudi' => 'سعودية', 'other' => 'غير سعودية']" />
            <div class="rounded-2xl border border-line bg-white p-5">
                <h2 class="font-bold text-brand">خصوصية بياناتكِ</h2>
                <ul class="mt-3 list-disc space-y-2 ps-5 leading-relaxed">
                    <li>نستخدم بياناتكِ لأغراض برنامج «مدارج» وحدها.</li>
                    <li>لا نبيعها، ولا نشاركها مع جهة خارج البرنامج إلا بإلزام نظامي.</li>
                    <li>نحميها: رقم الهوية ورقما الجوال مشفّرة، ولا يطّلع على طلبكِ إلا لجنة الفرز وإدارة البرنامج.</li>
                </ul>
                <label class="mt-4 flex min-h-11 cursor-pointer items-start gap-3">
                    <input type="checkbox" name="pledge_data" value="1" @checked(old('pledge_data')) @error('pledge_data') aria-invalid="true" aria-describedby="pledge_data-error" @enderror class="mt-1 size-5 shrink-0 accent-brand">
                    <span class="leading-relaxed">قرأتُ <a href="{{ route('privacy') }}" target="_blank" class="text-brand underline">سياسة الخصوصية وشروط الاستخدام</a>، وأوافق عليها وألتزم بها.</span>
                </label>
                @error('pledge_data')
                    <p id="pledge_data-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="min-h-12 w-full rounded-xl bg-brand font-semibold text-white hover:bg-brand-2">متابعة</button>
        </form>
    </section>
@endsection
