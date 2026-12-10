@extends('layouts.app')

@section('title', 'حسابي')

@section('content')
    <section class="mx-auto max-w-2xl px-5 py-16">
        <h1 class="text-2xl font-bold">حسابي</h1>
        <p class="mt-3 text-muted">دخلتِ بالبريد <span dir="ltr">{{ auth()->user()->email }}</span> ({{ auth()->user()->role->label() }}).</p>

        @if (auth()->user()->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Committee))
            <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                <li><a href="{{ route('screening.index') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">لوحة الفرز</a></li>
                <li><a href="{{ route('reports.index') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">التقارير والتصدير</a></li>
                <li><a href="{{ route('research.admin') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">البحوث والتحكيم</a></li>
                <li><a href="{{ route('measure.results') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">نتائج القياس القبلي والبعدي</a></li>
                @if (auth()->user()->isAdmin())
                    <li><a href="{{ route('admin.cohort') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">إعدادات الدفعة والاختبار</a></li>
                    <li><a href="{{ route('admin.courses') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">الدورات واللقاءات والحضور</a></li>
                    <li><a href="{{ route('admin.assignments') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">التكليفات والخطة البحثية</a></li>
                    <li><a href="{{ route('admin.content') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">الأسئلة الشائعة والدليل</a></li>
                    <li><a href="{{ route('admin.notices') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">قوالب الإشعارات</a></li>
                    <li><a href="{{ route('admin.team') }}" class="flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">حسابات الفريق</a></li>
                @endif
            </ul>
        @endif

        @if (auth()->user()->hasRole(\App\Enums\Role::Supervisor))
            <a href="{{ route('supervision.index') }}" class="mt-8 flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">البحوث المسندة إليك</a>
        @endif
        @if (auth()->user()->hasRole(\App\Enums\Role::Reviewer))
            <a href="{{ route('reviews.index') }}" class="mt-8 flex min-h-12 items-center rounded-xl border border-line bg-white px-5 font-medium text-brand hover:bg-cream">البحوث المسندة للتحكيم</a>
        @endif

        <form method="POST" action="{{ route('logout') }}" class="mt-8">
            @csrf
            <button type="submit" class="inline-flex min-h-11 items-center rounded-xl border border-brand px-5 font-medium text-brand hover:bg-cream">خروج</button>
        </form>
    </section>
@endsection
