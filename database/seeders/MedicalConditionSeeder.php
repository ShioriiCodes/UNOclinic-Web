<?php

namespace Database\Seeders;

use App\Models\MedicalCondition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds the master list of medical conditions used in Section D of the
 * IT Student Health Record Clinic form (19 conditions, same order as
 * the paper form).
 */
class MedicalConditionSeeder extends Seeder
{
    public function run(): void
    {
        $conditions = [
            'Asthma',
            'Measles',
            'Chicken Pox',
            'Meningitis',
            'Chronic Ear Infection',
            'Mumps',
            'Diabetes',
            'Primary Complex',
            'Epilepsy',
            'Rubella',
            'Fainting Spells',
            'Scoliosis',
            'Febrile Convulsions',
            'Skin Problems',
            'Heart Disorder',
            'Urinary Tract Infections',
            'Hepatitis A',
            'Whooping Cough',
            'Hepatitis B',
        ];

        foreach ($conditions as $i => $name) {
            MedicalCondition::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name'       => $name,
                    'sort_order' => $i + 1,
                ]
            );
        }
    }
}
