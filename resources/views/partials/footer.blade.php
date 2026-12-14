<footer class="mt-16 bg-brand text-white">
    <div class="mx-auto flex max-w-6xl flex-col items-center gap-3 px-5 py-10 text-center">
        <p class="font-display text-lg font-semibold">{{ config('madarij.organization.presidency') }}</p>
        <p class="text-sm text-white/85">{{ config('madarij.organization.agency') }}</p>
        <p class="text-sm text-white/85">{{ config('madarij.organization.library') }} · عن بُعد عبر منصة مدارج</p>
        <p class="text-sm">
            للتواصل:
            <a href="mailto:{{ config('madarij.contact_email') }}" class="font-medium underline underline-offset-4" dir="ltr">{{ config('madarij.contact_email') }}</a>
            · <a href="{{ route('privacy') }}" class="underline underline-offset-4">الخصوصية وشروط الاستخدام</a>
        </p>
        <p class="mt-4 text-xs text-white/70">{{ config('madarij.name') }} · رحلة علمية لإعداد الباحثات@if ($year = \App\Models\Cohort::current()?->hijri_year) · {{ $year }}هـ@endif</p>
    </div>
</footer>
