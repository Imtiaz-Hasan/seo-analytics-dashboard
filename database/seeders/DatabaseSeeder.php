<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        // In demo mode, also fill ClickHouse with fake analytics for a demo site.
        if (config('seo.demo_mode')) {
            Artisan::call('seo:seed-demo');
            $this->command->getOutput()->write(Artisan::output());
        }
    }
}
