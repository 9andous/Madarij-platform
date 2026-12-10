@extends('layouts.app')

@section('title', ($program ?? false) ? 'شهادة البرنامج' : 'شهادة إتمام الدورات')

@section('content')
    <article class="mx-auto my-12 max-w-3xl rounded-3xl border-4 border-double border-gold bg-white px-10 py-14 text-center">
        <img src="{{ asset('images/madarij-logo.png') }}" alt="شعار مدارج" class="mx-auto h-20">
        <p class="mt-6 text-sm text-muted">{{ config('madarij.organization.presidency') }} · {{ config('madarij.organization.agency') }} · {{ config('madarij.organization.library') }}</p>
        <h1 class="mt-8 font-display text-3xl font-bold text-brand">{{ ($program ?? false) ? 'شهادة إتمام البرنامج' : 'شهادة إتمام الدورات' }}</h1>
        <p class="mt-8 text-lg leading-loose">تشهد إدارة برنامج «مدارج» لإعداد الباحثات بأن الباحثة</p>
        <p class="mt-2 font-display text-2xl font-bold">{{ $application->full_name }}</p>
        @if ($program ?? false)
            <p class="mt-4 text-lg leading-loose">أتمّت متطلبات البرنامج كلها: الدورات بنسبة حضور <span dir="ltr">{{ number_format($rate['percent'], 2) }}%</span>، والبحث، والقياس.</p>
        @else
            <p class="mt-4 text-lg leading-loose">أتمّت حزمة الدورات التدريبية في البرنامج بنسبة حضور <span dir="ltr">{{ number_format($rate['percent'], 2) }}%</span>.</p>
        @endif
        <p class="mt-10 text-sm text-muted">رقم الطلب <span dir="ltr">{{ $application->reference }}</span> · {{ now()->timezone('Asia/Riyadh')->format('Y-m-d') }}</p>
        <p class="mt-6 text-xs text-muted">للحفظ PDF: اطبعي الصفحة واختاري «حفظ بصيغة PDF».</p>
    </article>
@endsection
