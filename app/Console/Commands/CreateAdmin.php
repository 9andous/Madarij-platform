<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * The first administrator is created interactively on the server
 * (docs/security/access-matrix.md). Later administrators are created from
 * inside the platform.
 */
class CreateAdmin extends Command
{
    protected $signature = 'madarij:create-admin';

    protected $description = 'إنشاء حساب إدارة بأمر تفاعلي على الخادم';

    public function handle(): int
    {
        // Without a terminal the questions get no answers and validation
        // fails, so the command cannot be scripted.
        $name = trim((string) $this->ask('الاسم'));
        $email = strtolower(trim((string) $this->ask('البريد الإلكتروني')));

        $validator = Validator::make(compact('name', 'email'), [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email]);
        $user->forceFill(['role' => Role::Admin, 'is_active' => true])->save();

        Audit::record('user.admin_created_cli', $user);

        $this->info('أُنشئ حساب الإدارة. الدخول برمز البريد مع عامل ثانٍ إلزامي.');

        return self::SUCCESS;
    }
}
