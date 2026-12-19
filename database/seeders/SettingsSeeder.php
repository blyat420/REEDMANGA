<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $values = config('reed.settings.defaults');

        // Contact details that were hard-coded in the prototype footer now live in Site settings.
        $values['contact_instagram'] = '@mr_jamaaal';
        $values['contact_email'] = 'rizalzmlps1@gmail.com';
        $values['footer_note'] = 'Designed and built by Rizal Jamalullail.';
        $values['home_genre_spotlight'] = 'fantasy';

        foreach ($values as $key => $value) {
            // Only fill keys that don't exist yet, so re-seeding never overwrites admin changes.
            SiteSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        SiteSetting::put([]); // clears the settings cache
    }
}
