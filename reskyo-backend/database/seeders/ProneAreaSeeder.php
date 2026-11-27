<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\IncidentType;
use App\Models\ProneArea;
use App\Services\ProneAreaService;
use Illuminate\Database\Seeder;

/**
 * Recorded prone-area zones for Digos City, tagged with the system's own
 * incident types (the same vocabulary used on incident reports).
 *
 * Polygon coordinates are approximate [lng, lat] rings aligned to the real
 * barangay geography (Poblacion/market core, the Davao Gulf coast belt, the
 * Davao–GenSan national highway line, San Miguel residential, and the upland
 * slopes toward Mt. Apo). They stay inside the Digos bounds
 * (config/digos.php). Re-check against CDRRMO/MGB hazard maps before the
 * defense to lock exact boundaries; the live report-hotspot overlay keeps the
 * map accurate to actual reports regardless.
 */
class ProneAreaSeeder extends Seeder
{
    public function run(): void
    {
        $type = fn (string $slug) => IncidentType::where('slug', $slug)->firstOrFail();
        $barangay = fn (string $name) => Barangay::where('name', $name)->first()?->id;

        $areas = [
            [
                'name' => 'Digos Central Market — Fire Prone',
                'barangay' => 'Zone II',
                'incident_type' => 'fire',
                'description' => 'Dense commercial stalls and buildings around the public market; structural-fire risk in the Poblacion core.',
                'polygon' => [
                    [125.3500, 6.7380],
                    [125.3590, 6.7380],
                    [125.3605, 6.7440],
                    [125.3560, 6.7490],
                    [125.3500, 6.7490],
                ],
            ],
            [
                'name' => 'Aplaya Coastal Belt — Rescue Prone',
                'barangay' => 'Aplaya',
                'incident_type' => 'rescue-operation',
                'description' => 'Low-lying coastline on the Davao Gulf at Aplaya; storm-surge, flash-flood and swimmer rescues.',
                'polygon' => [
                    [125.3820, 6.7640],
                    [125.3960, 6.7660],
                    [125.3980, 6.7740],
                    [125.3900, 6.7810],
                    [125.3820, 6.7780],
                ],
            ],
            [
                'name' => 'National Highway Corridor — Accident Prone',
                'barangay' => 'Tres de Mayo',
                'incident_type' => 'vehicular-accident',
                'description' => 'The Davao–General Santos national highway line crossing the city south-to-north; road-traffic incidents.',
                'polygon' => [
                    [125.3520, 6.6900],
                    [125.3620, 6.6950],
                    [125.3640, 6.7300],
                    [125.3600, 6.7650],
                    [125.3620, 6.7980],
                    [125.3530, 6.7960],
                    [125.3500, 6.7600],
                    [125.3520, 6.7250],
                    [125.3480, 6.6980],
                ],
            ],
            [
                'name' => 'San Miguel Residential Belt — Medical Prone',
                'barangay' => 'San Miguel',
                'incident_type' => 'medical-emergency',
                'description' => 'High-density residential blocks south of the Poblacion; frequent medical-emergency calls.',
                'polygon' => [
                    [125.3470, 6.7200],
                    [125.3600, 6.7200],
                    [125.3590, 6.7340],
                    [125.3480, 6.7340],
                ],
            ],
            [
                'name' => 'Binaton Upland — Rescue Prone',
                'barangay' => 'Binaton',
                'incident_type' => 'rescue-operation',
                'description' => 'Mountain foothills toward Mt. Apo; landslide and trekking-rescue operations.',
                'polygon' => [
                    [125.3250, 6.8450],
                    [125.3400, 6.8420],
                    [125.3500, 6.8550],
                    [125.3420, 6.8720],
                    [125.3280, 6.8680],
                ],
            ],
            [
                'name' => 'Sinawilan–San Roque Coastal Belt — Rescue Prone',
                'barangay' => 'Sinawilan',
                'incident_type' => 'rescue-operation',
                'description' => 'Northern Gulf coast (Sinawilan to San Roque); storm-surge and fishing-boat rescues.',
                'polygon' => [
                    [125.3850, 6.7950],
                    [125.3970, 6.8000],
                    [125.3990, 6.8300],
                    [125.3920, 6.8400],
                    [125.3830, 6.8300],
                ],
            ],
            [
                'name' => 'Kapatagan Upland (Mt. Apo Trailhead) — Rescue Prone',
                'barangay' => 'Kapatagan',
                'incident_type' => 'rescue-operation',
                'description' => 'Upland barangays on Mt. Apo\u2019s flank; trail rescue and landslide response.',
                'polygon' => [
                    [125.2950, 6.9300],
                    [125.3300, 6.9350],
                    [125.3450, 6.9550],
                    [125.3300, 6.9850],
                    [125.3000, 6.9750],
                    [125.2850, 6.9500],
                ],
            ],
        ];

        foreach ($areas as $area) {
            ProneArea::updateOrCreate(
                ['name' => $area['name']],
                [
                    'barangay_id' => $barangay($area['barangay']),
                    'incident_type_id' => $type($area['incident_type'])->id,
                    'source' => ProneArea::SOURCE_HAZARD,
                    'description' => $area['description'],
                    'polygon' => $area['polygon'],
                ]
            );
        }

        $updated = ProneAreaService::backfill();
        $this->command?->info("Prone areas seeded; {$updated} incidents re-tagged.");
    }
}
