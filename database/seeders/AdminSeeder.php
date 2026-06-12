<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds the single admin account from config/seo.php (driven by .env:
 * ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD). Idempotent.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => config('seo.admin.email')],
            [
                'name' => config('seo.admin.name'),
                'password' => Hash::make(config('seo.admin.password')),
                'email_verified_at' => now(),
            ],
        );
    }
}
