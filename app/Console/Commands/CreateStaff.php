<?php

namespace App\Console\Commands;

use App\Enums\StaffRole;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Creates a staff account from the command line. Used once on the live
 * server to make the first super admin; later accounts are added under Back office > Staff accounts.
 */
class CreateStaff extends Command
{
    protected $signature = 'maurisafe:create-staff
        {--name= : Full name}
        {--email= : Email address}
        {--role= : super_admin, admin or reviewer}';

    protected $description = 'Create a staff account (super admin, admin or reviewer)';

    public function handle(): int
    {
        $name = $this->option('name') ?: text('Full name', required: true);
        $email = Str::lower($this->option('email') ?: text('Email', required: true));
        $role = $this->option('role') ?: select('Role', StaffRole::options(), default: StaffRole::SuperAdmin->value);
        $plain = password('Password (12+ characters, upper and lower case, a number)', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'role' => $role, 'password' => $plain],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'role' => ['required', 'in:'.implode(',', array_column(StaffRole::cases(), 'value'))],
                'password' => ['required', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'password' => $plain,
            'email_verified_at' => now(),
        ]);

        Audit::record('staff.created', $user, [], ['role' => $role, 'via' => 'console'], null);

        $this->info("Created {$user->role->label()} {$user->email}. Two-factor setup is asked for at first sign-in.");

        return self::SUCCESS;
    }
}
