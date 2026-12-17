<?php

namespace App\Console\Commands;

use App\Models\Administrator;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Create an NGO administrator account:
 *
 *   php artisan aess:create-admin admin1
 */
class CreateAdmin extends Command
{
    protected $signature = 'aess:create-admin
                            {username : Login username (max 50 characters)}';

    protected $description = 'Create an NGO administrator account';

    public function handle(): int
    {
        $username = trim((string) $this->argument('username'));

        $password = (string) $this->secret('Password (min 8 characters)');
        $confirm = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'username' => $username,
            'password' => $password,
            'confirm' => $confirm,
        ], [
            'username' => ['required', 'max:50', 'unique:NGO_Administrator,Ausername'],
            'password' => ['required', 'min:8'],
            'confirm' => ['same:password'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($username, $password) {
            $user = User::create([
                'Upassword' => $password,
            ]);

            Administrator::create([
                'Ausername' => $username,
                'UserID' => $user->UserID,
            ]);
        });

        $this->info("Administrator '{$username}' created. Sign in at /admin/login.");

        return self::SUCCESS;
    }
}
