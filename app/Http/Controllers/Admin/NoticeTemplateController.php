<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Notices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * قوالب الإشعارات: the administration edits the subject and body of the main
 * notices; an empty override returns to the built-in text.
 */
class NoticeTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.notices', ['templates' => DB::table('notice_templates')->get()->keyBy('key')]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', Rule::in(array_keys(Notices::EDITABLE))],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:3000'],
        ]);

        if (blank($data['subject']) || blank($data['body'])) {
            DB::table('notice_templates')->where('key', $data['key'])->delete();
        } else {
            DB::table('notice_templates')->updateOrInsert(['key' => $data['key']], ['subject' => $data['subject'], 'body' => $data['body'], 'updated_at' => now(), 'created_at' => now()]);
        }
        Audit::record('notice_template.saved', null, ['key' => $data['key']]);

        return back()->with('status', 'حُفظ القالب.');
    }
}
