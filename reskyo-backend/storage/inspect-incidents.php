<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\EmergencyIncident;

$rows = EmergencyIncident::with('incidentType')
    ->orderBy('created_at')
    ->get(['id', 'incident_type_id', 'latitude', 'longitude', 'status', 'created_at']);

foreach ($rows as $r) {
    printf(
        "#%d  %-18s  %s,%s  %-19s  %s  zone=%s\n",
        $r->id,
        $r->incidentType?->slug ?? '?',
        number_format((float) $r->latitude, 4),
        number_format((float) $r->longitude, 4),
        $r->status,
        $r->created_at?->format('Y-m-d H:i'),
        $r->prone_area_id ?? '-'
    );
}
echo 'TOTAL='.$rows->count().PHP_EOL;
