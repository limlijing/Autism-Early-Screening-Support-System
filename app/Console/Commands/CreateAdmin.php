<?php

namespace App\Console\Commands;

use App\Models\Administrator;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Replaces the public setup_admin.php page (which let anyone create an admin).
 *
 *   php artisan aess:create-admin admin1
 */
class CreateAdmin extends Command
{
    protected $signature = 'aess:create-admin
                            {username : Login username (max 50 characters)}
                            {--name=NGO Administrator : Display name}
                            {--email= : Internal email (default: <username>@aess.local)}';

    protected $description = 'Create an NGO administrator account';

    public function handle(): int
    {
        $username = trim((string) $this->argument('username'));
        $email = strtolower(trim((string) ($this->option('email') ?: $username . '@aess.local')));

        $password = (string) $this->secret('Password (min 8 characters)');
        $confirm = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'confirm' => $confirm,
        ], [
            'username' => ['required', 'max:50', 'unique:administrators,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'min:8'],
            'confirm' => ['same:password'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($username, $email, $password) {
            $user = User::create([
                'name' => (string) $this->option('name'),
                'email' => $email,
                'password_hash' => $password, // hashed by the model cast
                'is_active' => true,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();

            Administrator::create([
                'user_id' => $user->user_id,
                'username' => $username,
                'admin_role' => 'NGO Administrator',
            ]);
        });

        $this->info("Administrator '{$username}' created. Sign in at /admin/login.");

        return self::SUCCESS;
    }
}
