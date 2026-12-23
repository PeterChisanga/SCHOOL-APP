<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Creates a platform (super) admin: a user above every school, with no
 * school_id. This is the only way to get one: sign-up and every form leave
 * is_super_admin alone.
 *
 *   php artisan platform:make-admin 0977000000
 */
class MakePlatformAdmin extends Command
{
    protected $signature = 'platform:make-admin
                            {phone : Phone number the admin logs in with}';

    protected $description = 'Create a platform admin who can see and manage every school';

    public function handle(): int
    {
        $phone = trim($this->argument('phone'));
        $user  = User::where('phone_number', $phone)->first();

        if ($user) {
            if ($user->isSuperAdmin()) {
                $this->info("{$phone} is already a platform admin.");
                return self::SUCCESS;
            }

            // Keep tenants and the platform apart: a school's user can't be
            // promoted. Platform admins use their own account.
            $this->error("{$phone} already belongs to a school account. Use a different phone number for the platform admin.");
            return self::FAILURE;
        }

        $data = [
            'first_name' => $this->ask('First name'),
            'last_name'  => $this->ask('Last name'),
            'email'      => $this->ask('Email (optional)') ?: null,
            'password'   => $this->secret('Password (min 8 characters)'),
        ];
        $data['password_confirmation'] = $this->secret('Confirm password');

        $validator = Validator::make($data, [
            'first_name' => 'required|string|max:255',
            'last_name'  => 'required|string|max:255',
            'email'      => 'nullable|email|max:255|unique:users,email',
            'password'   => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }
            return self::FAILURE;
        }

        $user = new User();
        $user->forceFill([
            'first_name'     => $data['first_name'],
            'last_name'      => $data['last_name'],
            'email'          => $data['email'],
            'phone_number'   => $phone,
            'password'       => Hash::make($data['password']),
            'user_type'      => 'super_admin',
            'school_id'      => null,
            'is_super_admin' => true,
        ])->save();

        $this->info("Platform admin created. Log in at /login with {$phone}.");
        return self::SUCCESS;
    }
}
