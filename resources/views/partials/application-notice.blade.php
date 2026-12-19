{{-- Where the application window stands; used by the hero and the closing block. --}}
@php($tz = 'Asia/Riyadh')
@switch ($applicationState)
    @case ('upcoming')
        يُفتح التسجيل في <span dir="ltr">{{ $cohort->application_opens_at->timezone($tz)->format('Y-m-d H:i') }}</span> بتوقيت مكة المكرمة، ويستمر {{ config('madarij.application.duration_label') }} أو حتى اكتمال {{ $cohort->application_cap }} متقدمة.
        @break
    @case ('open')
        التقديم مفتوح حتى <span dir="ltr">{{ $cohort->application_closes_at->timezone($tz)->format('Y-m-d H:i') }}</span> بتوقيت مكة المكرمة، أو حتى اكتمال {{ $cohort->application_cap }} متقدمة.
        @break
    @case ('closed')
        انتهى التقديم لهذه الدفعة، وتُعلن النتائج للمتقدمات عبر المنصة والبريد.
        @break
    @default
        التقديم مدته {{ config('madarij.application.duration_label') }}، ويُعلن موعد فتحه هنا قريباً.
@endswitch
