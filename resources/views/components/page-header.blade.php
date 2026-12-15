{{--
    Header band of a team page: breadcrumb back to the account home, the
    title, an optional description, and optional actions on the far side.
    The default slot goes under the title (badges, a reference).
--}}
@props([
    'title',
    'subtitle' => null,
    'back' => null,       // [url, label] of the parent page, between حسابي and this one
    'width' => 'max-w-6xl',
    'titleLtr' => false,
])
@php
    // The back button goes one level up: the parent page if there is one,
    // otherwise the account home.
    [$upUrl, $upLabel] = $back ?? [route('dashboard'), 'حسابي'];

    // The button moves into the empty space left of the content once the
    // screen leaves at least ~300px there: page width + 600px. Full class
    // names so Tailwind finds them.
    $aside = [
        'max-w-3xl' => 'min-[1370px]:absolute min-[1370px]:top-1/2 min-[1370px]:right-full min-[1370px]:mr-8 min-[1370px]:-translate-y-1/2',
        'max-w-4xl' => 'min-[1500px]:absolute min-[1500px]:top-1/2 min-[1500px]:right-full min-[1500px]:mr-8 min-[1500px]:-translate-y-1/2',
        'max-w-5xl' => 'min-[1630px]:absolute min-[1630px]:top-1/2 min-[1630px]:right-full min-[1630px]:mr-8 min-[1630px]:-translate-y-1/2',
        'max-w-6xl' => 'min-[1760px]:absolute min-[1760px]:top-1/2 min-[1760px]:right-full min-[1760px]:mr-8 min-[1760px]:-translate-y-1/2',
    ][$width] ?? '';
@endphp
<section class="bg-pattern border-b border-line bg-cream">
    <div class="relative mx-auto {{ $width }} px-5 py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <nav aria-label="مسار الصفحة" class="text-sm text-muted">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li><a href="{{ route('dashboard') }}" class="hover:text-brand hover:underline">حسابي</a></li>
                    @if ($back)
                        <li aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"/></svg></li>
                        <li><a href="{{ $back[0] }}" class="hover:text-brand hover:underline">{{ $back[1] }}</a></li>
                    @endif
                    <li aria-hidden="true"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"/></svg></li>
                    <li aria-current="page" class="font-medium text-brand" @if ($titleLtr) dir="ltr" @endif>{{ $title }}</li>
                </ol>
            </nav>
            {{-- Wide screens: in the empty space left of the content, centred on the band.
                 Narrower screens: on the left of the breadcrumb row. --}}
            <a href="{{ $upUrl }}" class="btn btn-secondary btn-back whitespace-nowrap {{ $aside }}">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                العودة إلى {{ $upLabel }}
            </a>
        </div>

        <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-3xl leading-snug font-bold" @if ($titleLtr) dir="ltr" @endif>{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-2 max-w-3xl leading-relaxed text-muted">{{ $subtitle }}</p>
                @endif
                {{ $slot }}
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-3 print:hidden">{{ $actions }}</div>
            @endisset
        </div>
    </div>
</section>
