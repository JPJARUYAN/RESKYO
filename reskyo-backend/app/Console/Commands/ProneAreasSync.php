<?php

namespace App\Console\Commands;

use App\Services\ProneAreaService;
use Illuminate\Console\Command;

class ProneAreasSync extends Command
{
    protected $signature = 'prone-areas:sync {--days=14 : recent-report window in days}';

    protected $description = 'Rebuild report-derived prone zones from recent incidents and re-tag them';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));

        $result = ProneAreaService::syncFromReports($days);

        $this->info("Rebuilt report-derived prone zones (window: {$days} days).");
        $this->info("Recorded zones: {$result['zones']}");
        $this->info("Incidents re-tagged: {$result['tagged']}");

        return self::SUCCESS;
    }
}
