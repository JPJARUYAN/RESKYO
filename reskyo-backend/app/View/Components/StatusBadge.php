<?php

namespace App\View\Components;

use App\Support\StatusCatalog;
use Illuminate\View\Component;
use Illuminate\View\View;

class StatusBadge extends Component
{
    public function __construct(
        public mixed $status,
        public string $type = 'resident'
    ) {
    }

    public function render(): View
    {
        $info = match ($this->type) {
            'dispatch' => StatusCatalog::dispatch((string) $this->status),
            'availability' => StatusCatalog::availability((string) $this->status),
            'account' => StatusCatalog::account((bool) $this->status),
            'incident-type' => StatusCatalog::incidentType((string) $this->status),
            default => StatusCatalog::resident((string) $this->status),
        };

        return view('components.status-badge', [
            'label' => $info['label'],
            'color' => $info['color'],
        ]);
    }
}
