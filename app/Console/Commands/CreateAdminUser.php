<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Creates an administrator with a generated password, printed once so it can
 * be used to sign in. The password meets the production password rules:
 * twenty characters mixing upper and lower case letters, numbers and symbols.
 */
final class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:create-admin-user
                            {email : The administrator\'s email address, used to sign in}
                            {--name=Administrator : The name shown in the app}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an admin user with a generated password';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $validator = Validator::make(
            ['email' => $this->argument('email'), 'name' => $this->option('name')],
            [
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'name' => ['required', 'string', 'max:255'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = Str::password(20);

        $user = User::create([
            'name' => $this->option('name'),
            'email' => $this->argument('email'),
            'password' => Hash::make($password),
            'is_admin' => true,
            'role' => Role::TEACHER,
            'email_verified_at' => now(),
        ]);

        $this->info('Admin user created. Sign in with:');
        $this->newLine();
        $this->line("  Email:    {$user->email}");
        $this->line("  Password: {$password}");
        $this->newLine();
        $this->warn('This password is not shown again. Change it under Settings → Security after signing in.');

        return self::SUCCESS;
    }
}
