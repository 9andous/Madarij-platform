<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Editable notice texts (قوالب الإشعارات). The administration may override a
 * notice's subject and body; placeholders like {reference} are filled in.
 * Without an override the built-in text is used.
 */
final class Notices
{
    /** Key => [label, placeholders]. The login code is not editable. */
    public const EDITABLE = [
        'application_received' => ['استلام الطلب', ['reference']],
        'test_reminder' => ['تذكير بالاختبار قبل الإغلاق', ['reference']],
        'accepted' => ['القبول', ['reference']],
        'regretted' => ['الاعتذار', ['reference']],
        'measure_pre' => ['فتح القياس القبلي', []],
        'measure_post' => ['فتح القياس البعدي', []],
        'assignment_new' => ['تكليف جديد', ['title', 'due']],
        'assignment_reminder' => ['تذكير بموعد التكليف', ['title', 'due']],
    ];

    /**
     * @param  array<string, string>  $vars
     * @return array{subject: string, body: string}|null
     */
    public static function override(string $key, array $vars): ?array
    {
        $row = DB::table('notice_templates')->where('key', $key)->first();
        if ($row === null) {
            return null;
        }

        $fill = fn (string $text) => strtr($text, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => $v])->all());

        return ['subject' => $fill($row->subject), 'body' => $fill($row->body)."\n\n".route('login')];
    }
}
