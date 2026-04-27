<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'clinic_name'                     => 'UNOclinic',
            'campus_name'                     => 'Palawan State University – Quezon Campus',
            'clinic_address'                  => null,
            'clinic_contact_number'           => null,
            'clinic_email'                    => null,
            'clinic_logo'                     => null,
            'authorized_signatory_name'       => null,
            'authorized_signatory_position'   => null,
            'authorized_signatory_license_no' => null,
            'health_clearance_disclaimer'     => 'This DOES NOT serve as a Medical Certificate.',
            'clinic_footer_text'              => null,
            'expiry_warning_days'             => '30',
            'default_reorder_level'           => null,
            'maintenance_note'                => null,
        ];

        foreach ($defaults as $key => $value) {
            Setting::updateOrCreate(
                ['setting_key' => $key],
                ['setting_value' => $value]
            );
        }
    }
}

