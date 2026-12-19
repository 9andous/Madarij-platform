@extends('layouts.app')

@section('title', 'حسابي')

@php
    $user = auth()->user();

    // Line icons, 24px grid, drawn with currentColor.
    $icons = [
        'screening' => '<path d="M3 4h18l-7 8.5V18l-4 2v-7.5L3 4z"/>',
        'reports' => '<path d="M4 20V11M10 20V5M16 20v-6M2 20h20"/>',
        'research' => '<path d="M7 3h7l5 5v13H7V3z"/><path d="M14 3v5h5M10 13h6M10 17h6"/>',
        'measure' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'cohort' => '<path d="M4 6h9M17 6h3M4 12h3M11 12h9M4 18h11M19 18h1"/><circle cx="15" cy="6" r="2"/><circle cx="9" cy="12" r="2"/><circle cx="17" cy="18" r="2"/>',
        'courses' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'assignments' => '<path d="M10 6h10M10 12h10M10 18h10M4 6l1.5 1.5L8 5M4 12l1.5 1.5L8 11M4 18l1.5 1.5L8 17"/>',
        'content' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .8-1 1.5v.7M12 17h.01"/>',
        'notices' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'team' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        'supervision' => '<circle cx="10" cy="8" r="3.5"/><path d="M3.5 20a6.5 6.5 0 0 1 11-4.7M15 19l2 2 4-4"/>',
        'reviews' => '<path d="M4 20h4L19 9l-4-4L4 16v4zM13.5 6.5l4 4"/>',
    ];

    $groups = [];

    if ($user->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Committee)) {
        $groups[] = [
            'title' => 'الفرز والمتابعة',
            'items' => [
                ['route' => 'screening.index', 'icon' => 'screening', 'title' => 'لوحة الفرز', 'text' => 'مراجعة الطلبات وترتيبها واعتماد قائمة المقبولات'],
                ['route' => 'reports.index', 'icon' => 'reports', 'title' => 'التقارير والتصدير', 'text' => 'الإحصاءات وتصدير البيانات والتقرير الختامي'],
                ['route' => 'research.admin', 'icon' => 'research', 'title' => 'البحوث والتحكيم', 'text' => 'متابعة البحوث وإسناد الإشراف والتحكيم والفائزات'],
                ['route' => 'measure.results', 'icon' => 'measure', 'title' => 'نتائج القياس القبلي والبعدي', 'text' => 'مقارنة نتائج المتدربات قبل الدورات وبعدها'],
            ],
        ];
    }

    if ($user->isAdmin()) {
        $groups[] = [
            'title' => 'إدارة البرنامج',
            'items' => [
                ['route' => 'admin.cohort', 'icon' => 'cohort', 'title' => 'إعدادات الدفعة والاختبار', 'text' => 'مواعيد الدفعة والحصص وبنك الأسئلة'],
                ['route' => 'admin.courses', 'icon' => 'courses', 'title' => 'الدورات واللقاءات والحضور', 'text' => 'جدول الدورات ورموز اللقاءات وسجل الحضور'],
                ['route' => 'admin.assignments', 'icon' => 'assignments', 'title' => 'التكليفات والخطة البحثية', 'text' => 'التكليفات المطلوبة ومتابعة تسليمها'],
                ['route' => 'admin.content', 'icon' => 'content', 'title' => 'الأسئلة الشائعة والدليل', 'text' => 'محتوى الأسئلة الشائعة وملف الدليل الإرشادي'],
                ['route' => 'admin.notices', 'icon' => 'notices', 'title' => 'قوالب الإشعارات', 'text' => 'نصوص رسائل البريد والإشعار الجماعي'],
                ['route' => 'admin.team', 'icon' => 'team', 'title' => 'حسابات الفريق', 'text' => 'حسابات اللجنة والمشرفات والمحكّمات'],
            ],
        ];
    }

    $own = [];
    if ($user->hasRole(\App\Enums\Role::Supervisor)) {
        $own[] = ['route' => 'supervision.index', 'icon' => 'supervision', 'title' => 'البحوث المسندة إليك', 'text' => 'البحوث التي تشرفين عليها وملاحظاتك عليها'];
    }
    if ($user->hasRole(\App\Enums\Role::Reviewer)) {
        $own[] = ['route' => 'reviews.index', 'icon' => 'reviews', 'title' => 'البحوث المسندة للتحكيم', 'text' => 'البحوث المطلوب تحكيمها ونماذج التقييم'];
    }
    if ($own) {
        $groups[] = ['title' => 'أعمالي', 'items' => $own];
    }
@endphp

@section('content')
    {{-- Welcome band --}}
    <section class="bg-pattern border-b border-line bg-cream">
        <div class="mx-auto flex max-w-6xl flex-col gap-6 px-5 py-10 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-medium text-gold">لوحة التحكم</p>
                <h1 class="mt-2 text-3xl font-bold">حسابي</h1>
                <p class="mt-2 text-muted">اختاري القسم الذي تريدين العمل عليه.</p>
            </div>

            <div class="flex items-center gap-3 rounded-2xl border border-line bg-white px-4 py-3 shadow-sm">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand text-white" aria-hidden="true">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                </span>
                <div class="min-w-0">
                    <span class="inline-flex rounded-full bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-honey-700">{{ $user->role->label() }}</span>
                    <p class="mt-1 truncate text-sm text-ink" dir="ltr">{{ $user->email }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Sections --}}
    <div class="mx-auto max-w-6xl space-y-12 px-5 py-12">
        <x-flash />
        @foreach ($groups as $group)
            <section aria-labelledby="group-{{ $loop->index }}">
                <div class="flex items-center gap-4">
                    <h2 id="group-{{ $loop->index }}" class="shrink-0 font-display text-lg font-bold text-brand">{{ $group['title'] }}</h2>
                    <span class="h-px flex-1 bg-line" aria-hidden="true"></span>
                </div>

                {{-- Four cards sit four across; other counts three across. --}}
                <ul @class(['mt-5 grid gap-4 sm:grid-cols-2', 'lg:grid-cols-4' => count($group['items']) === 4, 'lg:grid-cols-3' => count($group['items']) !== 4])>
                    @foreach ($group['items'] as $item)
                        <li>
                            <a href="{{ route($item['route']) }}" class="card-hover group flex h-full items-start gap-4 rounded-2xl border border-line bg-white p-5 hover:border-gold-bright/60">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-mist text-brand transition-colors group-hover:bg-brand group-hover:text-white" aria-hidden="true">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$item['icon']] !!}</svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold text-brand">{{ $item['title'] }}</span>
                                    <span class="mt-1 block text-sm leading-relaxed text-muted">{{ $item['text'] }}</span>
                                </span>
                                <svg class="mt-1 size-5 shrink-0 text-line transition group-hover:-translate-x-1 group-hover:text-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
@endsection
