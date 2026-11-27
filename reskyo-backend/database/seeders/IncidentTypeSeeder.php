<?php

namespace Database\Seeders;

use App\Models\IncidentType;
use Illuminate\Database\Seeder;

class IncidentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Vehicular Accident', 'slug' => 'vehicular-accident', 'description' => 'Road traffic incidents involving vehicles.'],
            ['name' => 'Medical Emergency', 'slug' => 'medical-emergency', 'description' => 'Life-threatening or urgent medical situations.'],
            ['name' => 'Fire', 'slug' => 'fire', 'description' => 'Structural, residential, or grass fires.'],
            ['name' => 'Rescue Operation', 'slug' => 'rescue-operation', 'description' => 'Extrication and rescue of persons in danger.'],
            ['name' => 'Other', 'slug' => 'other', 'description' => 'Other types of emergencies not covered above.'],
        ];

        foreach ($types as $type) {
            IncidentType::updateOrCreate(['slug' => $type['slug']], $type);
        }
    }
}
