<?php

namespace App\Console\Commands;

use App\Rules\PhoneNumber;
use App\Services\AccountService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * The only way to create an administrator besides the seeder: there is no
 * such screen or endpoint, by design (A-W06).
 */
#[Signature('taiga:create-admin')]
#[Description('Create a platform administrator account')]
class CreateAdminCommand extends Command
{
    public function handle(AccountService $accounts): int
    {
        $data = [
            'name' => text('الاسم', required: true),
            'email' => mb_strtolower(trim(text('البريد الإلكتروني', required: true))),
            'phone' => text('رقم الهاتف', required: true),
            'password' => password('كلمة المرور', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', new PhoneNumber],
            'password' => ['required', 'max:64', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $admin = $accounts->createAdministrator($data);

        $this->components->info("Administrator [{$admin->email}] created.");

        return self::SUCCESS;
    }
}
