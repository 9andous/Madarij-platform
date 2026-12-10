<?php

// Program content shown on the public site. Source: requirements document and
// the approved design canvas (6 December 2026). The admin settings module will
// take these values over per cohort; until then they are read from here.

return [

    'name' => 'مدارج',
    'title' => 'برنامج «مدارج» لإعداد الباحثات',
    'tagline' => 'حاضنة علمية ورحلة تأهيلية تأخذ بيدكِ من اختيار الفكرة إلى ترشيح بحثكِ للنشر، ليكون علمكِ خدمةً للحرمين الشريفين وقاصديهما.',
    'year' => '1448هـ',

    'organization' => [
        'presidency' => 'رئاسة الشؤون الدينية بالمسجد الحرام والمسجد النبوي',
        'agency' => 'وكالة الشؤون العلمية والتوجيهية النسائية',
        'library' => 'مكتبة الحرم المكي الشريف',
    ],

    'contact_email' => 'wdlr@prh.gov.sa',

    // True once the agency approves the privacy text (requirements, item 5).
    'privacy_approved' => false,

    // Email sign-in codes (security plan 4.1).
    // Cloudflare Turnstile on the sign-in form (Safwan chose it, 7 Dec 2026).
    // Off until both keys are set in the environment.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET'),
    ],

    'auth' => [
        'code_ttl_minutes' => 10,
        'max_attempts' => 5,
        'resend_seconds' => 60,
        'sends_per_hour' => 5,
        'ip_requests_per_hour' => 30,
        // Daily and site-wide ceilings on code emails (review of 7 Dec 2026),
        // so a script cannot burn the sending quota during registration week.
        'sends_per_day' => 10,
        // Team accounts get a higher hourly limit instead of none, so strangers
        // cannot lock them out yet cannot flood their mailbox either.
        'team_sends_per_hour' => 20,
        'ip_requests_per_day' => 60,
        'global_sends_per_hour' => 600,
        // Team sessions: idle and absolute limits in minutes (baseline 4.2).
        'team_idle_minutes' => 30,
        'team_absolute_minutes' => 480,
        'recovery_codes' => 8,
        // Authenticator-app second factor for team accounts. Off by Safwan's
        // decision of 6 December 2026 (docs/security/exceptions.md); each team
        // sign-in sends an alert email instead. Set true to require it again.
        'team_two_factor' => (bool) env('MADARIJ_TEAM_TWO_FACTOR', false),
    ],

    'application' => [
        'duration_label' => 'أسبوع واحد',
        'cap' => 300,
    ],

    // Pass test (rule ق-06). Count and duration are proposals pending the agency.
    'test' => [
        'question_count' => 40,
        'duration_minutes' => 40,
    ],

    'funnel' => [
        ['count' => 300, 'label' => 'متقدمة وفق المؤهلات'],
        ['count' => 200, 'label' => 'متدربة بعد الاختبار والفرز'],
        ['count' => 10, 'label' => 'بحوث مرشحة للتحكيم والنشر'],
        ['count' => 3, 'label' => 'بحوث فائزة بجوائز البرنامج'],
    ],

    'stages' => [
        ['title' => 'التأسيس والتهيؤ', 'text' => 'التقديم، واختبار الاجتياز، واختيار 200 متدربة، ثم القياس القبلي على المنصة'],
        ['title' => 'الدورات والتكليفات', 'text' => 'حضور ثماني دورات عن بُعد، وإرسال التكليفات والخطة البحثية'],
        ['title' => 'التطبيق العملي', 'text' => 'كتابة البحث ورفعه كاملاً على المنصة'],
        ['title' => 'التحكيم والإشراف والإخراج', 'text' => 'للبحوث العشرة المؤهلة: الإشراف والتحكيم، والترشيح للنشر في مجلة الحرمين'],
        ['title' => 'التكريم والاستدامة', 'text' => 'الحفل الختامي والقياس وتكريم المتميزات'],
    ],

    'courses' => [
        ['title' => 'منهجية البحث العلمي والأدوات الرقمية: من الفكرة إلى صياغة الخطة', 'trainer' => 'د. أمل تلمساني'],
        ['title' => 'مهارات البحث في قواعد المعلومات الرقمية', 'trainer' => 'د. أعياد دقنة'],
        ['title' => 'مهارات الكتابة الأكاديمية', 'trainer' => 'أ.د. مقبل الدعدي'],
        ['title' => 'توظيف أدوات الذكاء الاصطناعي في البحوث العلمية', 'trainer' => 'د. حمد الحبشي'],
        ['title' => 'تنسيق الرسائل العلمية عبر برنامج وورد', 'trainer' => 'د. سارة الشرفي'],
        ['title' => 'التدريب على المكتبة الشاملة', 'trainer' => 'د. مها القرني'],
        ['title' => 'مهارات كتابة المقدمة والخاتمة والملاحق', 'trainer' => 'د. عائشة الحربي'],
        ['title' => 'أخطاء كتابة البحوث ومناقشتها، والجاهزية للتحكيم والنشر', 'trainer' => 'د. هناء الأحيدب'],
    ],

    'features' => [
        'حزمة ثماني دورات مهارية واحترافية',
        'بيئة بحثية عن بُعد ومجانية',
        'التمكين التقني والرقمي',
        'ربط الأبحاث باحتياجات واقعية',
        'ترشيح البحث للنشر في مجلة الحرمين الشريفين',
        'شهادات من رئاسة الشؤون الدينية',
    ],

    'prizes' => [
        ['place' => 'المركز الأول', 'amount' => 10000],
        ['place' => 'المركز الثاني', 'amount' => 5000],
        ['place' => 'المركز الثالث', 'amount' => 2500],
    ],

    'conditions' => [
        'سعودية الجنسية',
        'بكالوريوس مع سبق كتابة بحث، أو ماجستير، أو دكتوراه',
        'تقدير ممتاز أو جيد جداً مرتفع',
        'تخصص شرعي، ويُستثنى منه موظفات رئاسة الشؤون الدينية',
        'اجتياز اختبار الاجتياز بعد التقديم، من كتاب «مدارج البحث العلمي» الذي أعدّه فريق البرنامج',
        'الالتزام بحضور لا يقل عن 90% من اللقاءات عن بُعد',
    ],

    'fields' => [
        'موضوعات عقدية',
        'موضوعات فقهية وأصولية',
        'موضوعات قرآنية وحديثية',
        'موضوعات دعوية وتربوية',
        'قضايا فكرية ومعاصرة',
    ],

    'seats' => [
        ['count' => 70, 'label' => 'مقعداً للماجستير'],
        ['count' => 65, 'label' => 'مقعداً للبكالوريوس'],
        ['count' => 40, 'label' => 'مقعداً للدكتوراه'],
        ['count' => 25, 'label' => 'مقعداً لموظفات الرئاسة'],
    ],

    // Only questions whose answers are settled in the requirements; the admin
    // module will manage the full list.
    'faq' => [
        ['q' => 'هل البرنامج كله عن بُعد؟', 'a' => 'نعم. الدورات تُقام عن بُعد، ويُسجَّل الحضور والتقييم من المنصة برمز كل لقاء.'],
        ['q' => 'ما مصدر أسئلة اختبار الاجتياز؟', 'a' => 'كتاب «مدارج البحث العلمي» الذي أعدّه فريق البرنامج، ويُتاح في صفحة حالة الطلب بعد إرساله.'],
    ],

    // Screening defaults (requirements ق-07 to ق-13); each cohort may override
    // trainees, quotas and pass_mark from the admin settings.
    'screening' => [
        'trainees' => 200,
        'pass_mark' => 25,
        'quotas' => ['presidency' => 25, 'masters' => 70, 'bachelor' => 65, 'phd' => 40],
        'weights' => [
            'test' => 40,
            'qualification' => ['phd' => 30, 'masters' => 20, 'bachelor' => 10],
            'courses' => 15,
            'grade' => ['excellent' => 15, 'very_good_high' => 10],
        ],
    ],

    // Pre and post self-assessment: the same twelve skills in the same order.
    'measure' => [
        'question' => 'حددي المستوى الحالي (مدى إتقانكِ لها الآن)',
        'scale' => [1 => 'منخفض جداً', 2 => 'منخفض', 3 => 'متوسط', 4 => 'مرتفع', 5 => 'مرتفع جداً'],
        'skills' => [
            'اختيار فكرة بحثية أصيلة',
            'صياغة مشكلة البحث وتساؤلاته',
            'كتابة خطة البحث (السمينار)',
            'الكتابة الأكاديمية والصياغة العلمية',
            'استخدام المكتبة الشاملة',
            'البحث في قواعد المعلومات الرقمية',
            'توظيف الذكاء الاصطناعي بأخلاقيات البحث',
            'التوثيق الآلي (Zotero / EndNote)',
            'تنسيق الرسائل العلمية في وورد',
            'كتابة المقدمة والخاتمة والتوصيات',
            'اكتشاف الأخطاء المنهجية واللغوية',
            'تجنب الانتحال العلمي',
        ],
    ],

    // Attendance and evaluation from the platform (rules ق-14, ق-25 to ق-28).
    'attendance' => [
        'threshold' => 90,
        'grace_minutes' => 15,
        'zoom_lead_minutes' => 15,
        'questions' => [
            ['text' => 'وضوح أهداف الدورة', 'about' => 'course'],
            ['text' => 'فائدة المحتوى لبحثكِ', 'about' => 'course'],
            ['text' => 'تنظيم وقت اللقاء', 'about' => 'course'],
            ['text' => 'إتقان المدرب للمادة', 'about' => 'trainer'],
            ['text' => 'وضوح العرض والشرح', 'about' => 'trainer'],
            ['text' => 'التفاعل مع الأسئلة', 'about' => 'trainer'],
        ],
    ],

    // Research stage: picks and blind review (rules ق-16 to ق-19).
    'research' => [
        // Blind review: PDFs are cleaned with qpdf (Safwan approved it, 7 Dec 2026).
        // Can be switched off only in the test suite, which has no qpdf.
        'scrub_pdf' => env('APP_ENV') === 'testing' ? (bool) env('MADARIJ_SCRUB_PDF', true) : true,
        'qpdf' => env('MADARIJ_QPDF', 'qpdf'),
        'top' => 10,
        'winners' => 3,
        'max_kb' => 20480,
        'criteria' => [
            'الأصالة والأهمية',
            'الالتزام بالدليل المنهجي',
            'التوثيق الآلي الرقمي',
            'السلامة اللغوية',
            'السلامة المنهجية ودقة التوثيق',
        ],
    ],

    // Upload limit for trainee files (setting «حجم الملف»).
    'uploads' => ['max_kb' => 5120],

    // Trial copy only (APP_ENV=staging); see madarij:trial-setup.
    'trial' => [
        'admin_email' => env('TRIAL_ADMIN_EMAIL'),
        'committee_email' => env('TRIAL_COMMITTEE_EMAIL'),
    ],

];
