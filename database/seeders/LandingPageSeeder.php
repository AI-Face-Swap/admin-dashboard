<?php

namespace Database\Seeders;

use App\Models\LandingPage;
use Illuminate\Database\Seeder;

class LandingPageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (LandingPage::ALLOWED_SLUGS as $slug) {
            LandingPage::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => LandingPage::defaultNameFor($slug),
                    'content' => LandingPage::defaultsFor($slug),
                    'is_active' => true,
                ]
            );
        }
    }
}
