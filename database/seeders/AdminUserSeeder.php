<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Creează primul administrator din ADMIN_EMAILS, cu parola din ADMIN_PASSWORD.
     * Un cont existent nu își schimbă parola, deci modificările făcute în panou rămân.
     */
    public function run(): void
    {
        $email = config('app.admin_emails')[0] ?? null;
        $password = config('app.admin_password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            $this->command?->warn('ADMIN_EMAILS sau ADMIN_PASSWORD lipsesc. Administratorul nu a fost creat.');

            return;
        }

        User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => 'Administrator', 'password' => Hash::make($password)],
        );
    }
}
