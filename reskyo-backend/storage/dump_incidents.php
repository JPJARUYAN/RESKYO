<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\EmergencyIncident;
EmergencyIncident::get(['id','incident_type_id','latitude','longitude','prone_area_id'])->each(function ($i) {
    echo $i->id, ' | type=', $i->incident_type_id, ' | lat=', $i->latitude, ' | lng=', $i->longitude, ' | zone=', $i->prone_area_id ?? '-', PHP_EOL;
});
echo '--- zones ---', PHP_EOL;
App\Models\ProneArea::get(['id','name','source'])->each(function ($z) {
    echo $z->id, ' | ', $z->name, ' | ', $z->source, PHP_EOL;
});
