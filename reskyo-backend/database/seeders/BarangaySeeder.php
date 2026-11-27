<?php

namespace Database\Seeders;

use App\Models\Barangay;
use Illuminate\Database\Seeder;

class BarangaySeeder extends Seeder
{
    public function run(): void
    {
        $barangays = [
            'Aplaya',
            'Balabag',
            'Binaton',
            'Cogon',
            'Colorado',
            'Dawis',
            'Dulangan',
            'Goma',
            'Igpit',
            'Kapatagan',
            'Kiagot',
            'Lungag',
            'Mahayahay',
            'Matti',
            'Ruparan',
            'San Agustin',
            'San Jose',
            'San Miguel',
            'San Roque',
            'Sinawilan',
            'Soong',
            'Tiguman',
            'Tres de Mayo',
            'Zone I',
            'Zone II',
            'Zone III',
        ];

        foreach ($barangays as $name) {
            Barangay::firstOrCreate(['name' => $name]);
        }
    }
}
