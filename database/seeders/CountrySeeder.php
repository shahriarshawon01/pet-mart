<?php

namespace Database\Seeders;

use App\Core\Locations\Country;
use Illuminate\Database\Seeder;

/** Countries members most often live in (Bangladesh first, then common NRB destinations). Admins can add more. */
class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['BD', 'Bangladesh', 'বাংলাদেশ', '+880'],
            ['SA', 'Saudi Arabia', 'সৌদি আরব', '+966'],
            ['AE', 'United Arab Emirates', 'সংযুক্ত আরব আমিরাত', '+971'],
            ['QA', 'Qatar', 'কাতার', '+974'],
            ['KW', 'Kuwait', 'কুয়েত', '+965'],
            ['OM', 'Oman', 'ওমান', '+968'],
            ['BH', 'Bahrain', 'বাহরাইন', '+973'],
            ['MY', 'Malaysia', 'মালয়েশিয়া', '+60'],
            ['SG', 'Singapore', 'সিঙ্গাপুর', '+65'],
            ['GB', 'United Kingdom', 'যুক্তরাজ্য', '+44'],
            ['US', 'United States', 'যুক্তরাষ্ট্র', '+1'],
            ['CA', 'Canada', 'কানাডা', '+1'],
            ['AU', 'Australia', 'অস্ট্রেলিয়া', '+61'],
            ['IT', 'Italy', 'ইতালি', '+39'],
            ['DE', 'Germany', 'জার্মানি', '+49'],
            ['FR', 'France', 'ফ্রান্স', '+33'],
            ['JP', 'Japan', 'জাপান', '+81'],
            ['IN', 'India', 'ভারত', '+91'],
        ];

        foreach ($countries as $i => [$iso2, $name, $bn, $dial]) {
            Country::updateOrCreate(['iso2' => $iso2], ['name' => $name, 'bn_name' => $bn, 'dial_code' => $dial, 'sort_order' => $i, 'status' => true]);
        }
    }
}
